<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductDownload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Instaladores de produto em partes (chunks) para contornar o limite de upload
 * do servidor (64 MB). Cada parte vai para tmp-uploads/<upload_id>/ no disco
 * privado 'local'; ao final, as partes sao montadas em downloads/<slug>/.
 */
class DownloadController extends Controller
{
    public const DISK = 'local';

    public const TMP_DIR = 'tmp-uploads';

    /** Extensoes aceitas para instaladores. */
    public const EXTENSIONS = ['exe', 'msi', 'apk', 'deb', 'rpm', 'dmg', 'zip', 'pkg', 'appimage'];

    /** Tamanho maximo de um instalador montado (4 GB). */
    public const MAX_BYTES = 4 * 1024 * 1024 * 1024;

    private const UPLOAD_ID_PATTERN = '/^[A-Za-z0-9-]{8,64}$/';

    /**
     * Recebe uma parte do arquivo. Campos: upload_id, index, total, filename, chunk.
     */
    public function chunk(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'upload_id' => ['required', 'string', 'regex:'.self::UPLOAD_ID_PATTERN],
            'index' => ['required', 'integer', 'min:0', 'max:100000'],
            'total' => ['required', 'integer', 'min:1', 'max:100000'],
            'filename' => ['required', 'string', 'max:255'],
            'chunk' => ['required', 'file', 'max:9216'], // 9 MB em KB (partes de 8 MB)
        ]);

        if ($data['index'] >= $data['total']) {
            return $this->error('Indice da parte fora do total informado.');
        }

        if ($this->safeFilename($data['filename']) === null) {
            return $this->error('Extensao de arquivo nao permitida.');
        }

        Storage::disk(self::DISK)->putFileAs(
            $this->tmpDir($data['upload_id']),
            $request->file('chunk'),
            sprintf('%06d.part', $data['index']),
        );

        return response()->json(['ok' => true, 'index' => $data['index']]);
    }

    /**
     * Monta as partes enviadas e cria o registro do instalador.
     */
    public function finish(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'upload_id' => ['required', 'string', 'regex:'.self::UPLOAD_ID_PATTERN],
            'platform' => ['required', 'string', 'in:'.implode(',', ProductDownload::PLATFORMS)],
            'version' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z._+-]+$/'],
            'filename' => ['required', 'string', 'max:255'],
        ]);

        $name = $this->safeFilename($data['filename']);

        if ($name === null) {
            return $this->error('Extensao de arquivo nao permitida.');
        }

        $disk = Storage::disk(self::DISK);
        $tmp = $this->tmpDir($data['upload_id']);

        if (! $disk->directoryExists($tmp)) {
            return $this->error('Upload nao encontrado ou expirado. Envie o arquivo novamente.');
        }

        $parts = $this->orderedParts($tmp);

        if ($parts === null) {
            return $this->error('Partes do upload incompletas. Envie o arquivo novamente.');
        }

        $size = array_sum(array_map(fn (string $part) => $disk->size($part), $parts));

        if ($size === 0 || $size > self::MAX_BYTES) {
            return $this->error('Tamanho do arquivo invalido.');
        }

        $target = $this->targetPath($product, $name);

        try {
            $this->assemble($parts, $target);
        } catch (Throwable $e) {
            $disk->delete($target);

            throw $e;
        }

        $download = $product->downloads()->create([
            'platform' => $data['platform'],
            'version' => $data['version'] ?? null,
            'original_name' => $name,
            'path' => $target,
            'size' => $disk->size($target),
            'downloads_count' => 0,
        ]);

        $disk->deleteDirectory($tmp);

        return response()->json([
            'ok' => true,
            'id' => $download->id,
            'message' => 'Instalador enviado com sucesso.',
        ], 201);
    }

    /**
     * Atualiza versao e plataforma de um instalador.
     */
    public function update(Request $request, Product $product, ProductDownload $download): RedirectResponse
    {
        $this->ensureBelongs($product, $download);

        $data = $request->validate([
            'platform' => ['required', 'string', 'in:'.implode(',', ProductDownload::PLATFORMS)],
            'version' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z._+-]+$/'],
        ]);

        $download->update([
            'platform' => $data['platform'],
            'version' => $data['version'] ?? null,
        ]);

        return back()->with('status', 'Instalador atualizado.');
    }

    /**
     * Remove o registro e o arquivo do disco privado.
     */
    public function destroy(Product $product, ProductDownload $download): RedirectResponse
    {
        $this->ensureBelongs($product, $download);

        Storage::disk(self::DISK)->delete($download->path);
        $download->delete();

        return back()->with('status', 'Instalador removido.');
    }

    /**
     * Nome seguro (ASCII, sem caminho, extensao permitida) ou null se invalido.
     */
    public function safeFilename(string $filename): ?string
    {
        $base = basename(str_replace('\\', '/', $filename));
        $base = Str::ascii($base);

        $extension = strtolower(pathinfo($base, PATHINFO_EXTENSION));

        if (! in_array($extension, self::EXTENSIONS, true)) {
            return null;
        }

        $stem = preg_replace('/[^A-Za-z0-9._-]+/', '-', pathinfo($base, PATHINFO_FILENAME));
        $stem = trim((string) $stem, '.-_');

        if ($stem === '') {
            return null;
        }

        return Str::limit($stem, 120, '').'.'.$extension;
    }

    private function tmpDir(string $uploadId): string
    {
        return self::TMP_DIR.'/'.$uploadId;
    }

    /**
     * Caminhos das partes ordenados, ou null se faltar alguma (sequencia 0..n-1).
     *
     * @return list<string>|null
     */
    private function orderedParts(string $tmp): ?array
    {
        $files = collect(Storage::disk(self::DISK)->files($tmp))
            ->sort()
            ->values()
            ->all();

        if ($files === []) {
            return null;
        }

        foreach ($files as $i => $file) {
            if (basename($file) !== sprintf('%06d.part', $i)) {
                return null;
            }
        }

        return $files;
    }

    /**
     * Caminho relativo final em downloads/<slug>/. Evita sobrescrever arquivo existente.
     */
    private function targetPath(Product $product, string $name): string
    {
        $disk = Storage::disk(self::DISK);
        $directory = 'downloads/'.$product->slug;
        $disk->makeDirectory($directory);

        $path = $directory.'/'.$name;

        if ($disk->exists($path)) {
            $path = $directory.'/'.Str::uuid()->toString().'-'.$name;
        }

        return $path;
    }

    /**
     * Concatena as partes em streaming (sem carregar tudo na memoria).
     *
     * @param  list<string>  $parts
     */
    private function assemble(array $parts, string $target): void
    {
        $disk = Storage::disk(self::DISK);
        $out = fopen($disk->path($target), 'wb');

        if ($out === false) {
            throw new \RuntimeException('Nao foi possivel criar o arquivo final.');
        }

        try {
            foreach ($parts as $part) {
                $in = fopen($disk->path($part), 'rb');

                if ($in === false) {
                    throw new \RuntimeException("Falha ao ler a parte {$part}.");
                }

                stream_copy_to_stream($in, $out);
                fclose($in);
            }
        } finally {
            fclose($out);
        }
    }

    private function ensureBelongs(Product $product, ProductDownload $download): void
    {
        abort_unless((int) $download->product_id === (int) $product->id, 404);
    }

    private function error(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 422);
    }
}
