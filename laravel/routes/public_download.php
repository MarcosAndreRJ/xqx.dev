<?php

use App\Http\Controllers\PublicDownloadController;
use Illuminate\Support\Facades\Route;

// Download publico de instaladores. Fora do grupo admin.
// O arquivo fica no disco privado 'local' e so sai por esta rota.
// O parametro se chama {slug} (e nao {product}) de proposito: admin_products.php registra
// um Route::bind('product') global que resolve por id e sobrescreveria o binding por slug.
Route::get('/baixar/{slug}/{download}', [PublicDownloadController::class, 'show'])
    ->name('download.file');
