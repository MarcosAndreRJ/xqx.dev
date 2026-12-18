<?php

use App\Http\Controllers\Admin\DownloadController;
use Illuminate\Support\Facades\Route;

// Incluido dentro do grupo 'admin' (prefixo /admin, nome admin., middleware auth).
// {product:id} resolve pelo id (nao pelo slug), conforme o fluxo de upload.

Route::post('produtos/{product:id}/downloads/chunk', [DownloadController::class, 'chunk'])
    ->name('products.downloads.chunk');

Route::post('produtos/{product:id}/downloads/finish', [DownloadController::class, 'finish'])
    ->name('products.downloads.finish');

Route::patch('produtos/{product:id}/downloads/{download}', [DownloadController::class, 'update'])
    ->name('products.downloads.update');

Route::delete('produtos/{product:id}/downloads/{download}', [DownloadController::class, 'destroy'])
    ->name('products.downloads.destroy');
