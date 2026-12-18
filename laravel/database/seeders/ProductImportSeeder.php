<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductDownload;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\File;
use RuntimeException;

/**
 * Importa os produtos atuais do site (lista P em tools/build_site.py) e os
 * instaladores listados em tools/downloads.json, a partir de Downloads/.
 *
 * Os instaladores sao copiados para storage/app/private/downloads/<slug>/
 * (disco 'local', nunca publico). Idempotente: pode ser executado varias vezes.
 */
class ProductImportSeeder extends Seeder
{
    /** @var array<string, string> extensao => plataforma */
    private const PLATFORM_BY_EXTENSION = [
        'exe' => 'windows',
        'apk' => 'android',
        'deb' => 'linux',
    ];

    /**
     * Raiz do projeto XQX (pasta acima de laravel/).
     */
    private function xqxRoot(): string
    {
        return dirname(base_path());
    }

    public function run(): void
    {
        $toolsDir = $this->xqxRoot().DIRECTORY_SEPARATOR.'tools';
        $downloadsDir = $this->xqxRoot().DIRECTORY_SEPARATOR.'Downloads';

        $products = $this->readProductList($toolsDir.DIRECTORY_SEPARATOR.'build_site.py');
        $downloads = $this->readDownloadsMap($toolsDir.DIRECTORY_SEPARATOR.'downloads.json');

        foreach ($products as $index => [$slug, $name, $color, $tagline]) {
            $files = $downloads[$slug] ?? [];

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'tagline' => $tagline,
                    'color' => $color,
                    'status' => $files === [] ? Product::STATUS_SOON : Product::STATUS_PUBLISHED,
                    'sort_order' => $index + 1,
                ],
            );

            foreach ($files as $entry) {
                $this->importDownload($product, (string) ($entry['file'] ?? ''), $downloadsDir);
            }
        }

        $this->command?->info(sprintf('%d produtos importados.', count($products)));
    }

    /**
     * Le a lista P do build_site.py: tuplas ("slug", "Nome", "#cor", "frase").
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private function readProductList(string $path): array
    {
        $source = $this->readFile($path);

        preg_match_all(
            '/^\s*\(\s*"([^"]+)"\s*,\s*"([^"]+)"\s*,\s*"(#[0-9a-fA-F]{6})"\s*,\s*"([^"]*)"\s*\)/m',
            $source,
            $matches,
            PREG_SET_ORDER,
        );

        if ($matches === []) {
            throw new RuntimeException("Nenhum produto encontrado em {$path}.");
        }

        return array_map(
            fn (array $m) => [$m[1], $m[2], strtolower($m[3]), $m[4]],
            $matches,
        );
    }

    /**
     * @return array<string, list<array{file: string, bytes?: int}>>
     */
    private function readDownloadsMap(string $path): array
    {
        $data = json_decode($this->readFile($path), true);

        if (! is_array($data)) {
            throw new RuntimeException("JSON invalido em {$path}.");
        }

        return $data;
    }

    private function importDownload(Product $product, string $fileName, string $downloadsDir): void
    {
        $fileName = basename($fileName);
        $source = $downloadsDir.DIRECTORY_SEPARATOR.$fileName;

        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $platform = self::PLATFORM_BY_EXTENSION[$extension] ?? null;

        if ($fileName === '' || $platform === null) {
            $this->command?->warn("Ignorado (plataforma desconhecida): {$fileName}");

            return;
        }

        if (! is_file($source)) {
            $this->command?->warn("Arquivo nao encontrado, ignorado: {$source}");

            return;
        }

        $disk = Storage::disk('local');
        $directory = 'downloads/'.$product->slug;
        $relativePath = $disk->putFileAs($directory, new File($source), $fileName);

        // Versao extraida do nome: "...-1.0.0-..." ou "..._0.1.3_..."
        $version = preg_match('/[-_](\d+\.\d+(?:\.\d+)*)/', $fileName, $m) ? $m[1] : null;

        ProductDownload::updateOrCreate(
            [
                'product_id' => $product->id,
                'original_name' => $fileName,
            ],
            [
                'platform' => $platform,
                'version' => $version,
                'path' => $relativePath,
                'size' => (int) filesize($source),
            ],
        );
    }

    private function readFile(string $path): string
    {
        if (! is_file($path)) {
            throw new RuntimeException("Arquivo nao encontrado: {$path}");
        }

        return (string) file_get_contents($path);
    }
}
