<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScreenshotRequest;
use App\Http\Requests\UpdateScreenshotRequest;
use App\Models\Product;
use App\Models\ProductScreenshot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ScreenshotController extends Controller
{
    private const DISK = 'public';

    private const MAX_WIDTH = 1600;

    private const JPEG_QUALITY = 85;

    private const WEBP_QUALITY = 85;

    /** @var array<string, string> mimetype => extensão */
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function store(StoreScreenshotRequest $request, Product $product): RedirectResponse
    {
        $max = ProductScreenshot::query()->where('product_id', $product->id)->max('sort_order');
        $position = $max === null ? 0 : ((int) $max) + 1;

        $saved = 0;
        $rejected = 0;

        foreach ($request->file('screenshots', []) as $file) {
            $path = $this->storeFile($file, $product);

            if ($path === null) {
                $rejected++;

                continue;
            }

            ProductScreenshot::create([
                'product_id' => $product->id,
                'path' => $path,
                'caption' => null,
                'sort_order' => $position++,
            ]);
            $saved++;
        }

        $redirect = redirect()->route('admin.products.edit', $product->id);

        if ($saved === 0) {
            return $redirect->with('error', 'Nenhum print foi salvo. Verifique os arquivos enviados.');
        }

        $message = $saved === 1 ? '1 print enviado.' : "{$saved} prints enviados.";

        if ($rejected > 0) {
            $message .= " {$rejected} arquivo(s) não puderam ser processados e foram ignorados.";
        }

        return $redirect->with('status', $message);
    }

    public function update(UpdateScreenshotRequest $request, Product $product, ProductScreenshot $screenshot): RedirectResponse
    {
        $screenshot->update(['caption' => $request->validated('caption')]);

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('status', 'Legenda salva.');
    }

    public function destroy(Product $product, ProductScreenshot $screenshot): RedirectResponse
    {
        $path = $screenshot->path;

        $screenshot->delete();
        Storage::disk(self::DISK)->delete($path);

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('status', 'Print excluído.');
    }

    /**
     * Sobe ou desce o print (direction = up | down).
     */
    public function move(Request $request, Product $product, ProductScreenshot $screenshot): RedirectResponse
    {
        $direction = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ])['direction'];

        $ids = ProductScreenshot::query()
            ->where('product_id', $product->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->values()
            ->all();

        $index = array_search($screenshot->id, $ids, true);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && isset($ids[$target])) {
            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

            foreach ($ids as $position => $id) {
                ProductScreenshot::query()->whereKey($id)->update(['sort_order' => $position]);
            }
        }

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('status', 'Ordem dos prints atualizada.');
    }

    /**
     * Salva o arquivo em products/<slug>/screenshots/<uuid>.<ext>.
     * Retorna o caminho no disco public ou null se o arquivo não puder ser processado.
     */
    private function storeFile(UploadedFile $file, Product $product): ?string
    {
        $mime = (string) $file->getMimeType();
        $extension = self::EXTENSIONS[$mime] ?? null;

        if ($extension === null) {
            return null;
        }

        $contents = $this->prepareImage($file, $mime);

        if ($contents === null) {
            return null;
        }

        $path = 'products/'.Str::slug($product->slug).'/screenshots/'.Str::uuid().'.'.$extension;

        Storage::disk(self::DISK)->put($path, $contents);

        return $path;
    }

    /**
     * Re-encode com GD: valida que é uma imagem de verdade, limita a largura a 1600px
     * e descarta metadados (EXIF etc.). Sem GD, devolve os bytes originais.
     */
    private function prepareImage(UploadedFile $file, string $mime): ?string
    {
        $raw = file_get_contents($file->getRealPath());

        if ($raw === false) {
            return null;
        }

        if (! extension_loaded('gd')) {
            return $raw;
        }

        $image = @imagecreatefromstring($raw);

        if ($image === false) {
            return null;
        }

        if (imagesx($image) > self::MAX_WIDTH) {
            $scaled = imagescale($image, self::MAX_WIDTH);

            if ($scaled !== false) {
                $image = $scaled;
            }
        }

        if ($mime !== 'image/jpeg') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        ob_start();
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($image, null, self::JPEG_QUALITY),
            'image/png' => imagepng($image, null, 6),
            'image/webp' => function_exists('imagewebp') && imagewebp($image, null, self::WEBP_QUALITY),
            default => false,
        };
        $encoded = ob_get_clean();

        if (! $ok || ! is_string($encoded) || $encoded === '') {
            return null;
        }

        return $encoded;
    }
}
