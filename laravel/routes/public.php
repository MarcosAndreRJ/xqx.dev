<?php

use App\Http\Controllers\ProductPageController;
use Illuminate\Support\Facades\Route;

// Lista de softwares (publicados + em breve).
Route::get('/produtos', [ProductPageController::class, 'index'])->name('products.index');

// Página do produto. O sufixo .html é aceito para manter os links antigos do site estático.
Route::get('/produtos/{slug}', [ProductPageController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*(?:\.html)?')
    ->name('products.show');
