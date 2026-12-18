<?php

use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ScreenshotController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

// Product usa o slug como route key; o admin trabalha com o id, então o {product} é resolvido por id.
// Ao gerar URLs use sempre o id: route('admin.products.edit', $product->id).
Route::bind('product', fn ($value) => Product::query()->findOrFail($value));

Route::post('products/{product}/move', [ProductController::class, 'move'])->name('products.move');

Route::resource('products', ProductController::class)->except(['show']);

// Prints: o {screenshot} é buscado dentro dos prints do {product} (404 para print de outro produto).
Route::resource('products.screenshots', ScreenshotController::class)
    ->only(['store', 'update', 'destroy'])
    ->scoped(['screenshot' => 'id']);

Route::post('products/{product}/screenshots/{screenshot}/move', [ScreenshotController::class, 'move'])
    ->scopeBindings()
    ->name('products.screenshots.move');
