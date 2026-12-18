<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductDownload;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PublicDownloadController extends Controller
{
    /**
     * Entrega o instalador. Conta o download somente para produtos publicados
     * e arquivos que existem de fato; caso contrario responde 404.
     */
    public function show(string $slug, ProductDownload $download): Response
    {
        $product = Product::query()->published()->where('slug', $slug)->first();

        abort_if($product === null, 404);
        abort_unless((int) $download->product_id === (int) $product->id, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($download->path), 404);

        $download->increment('downloads_count');

        return $disk->download($download->path, $download->original_name);
    }
}
