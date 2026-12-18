<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PasswordController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function () {
    // Login fica fora do auth: visitantes precisam acessar.
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'password.changed'])->group(function () {
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

        Route::get('senha', [PasswordController::class, 'edit'])->name('password.edit');
        Route::post('senha', [PasswordController::class, 'update'])->name('password.update');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        if (file_exists(__DIR__.'/admin_products.php')) {
            require __DIR__.'/admin_products.php';
        }

        if (file_exists(__DIR__.'/admin_downloads.php')) {
            require __DIR__.'/admin_downloads.php';
        }
    });
});

if (file_exists(__DIR__.'/public_download.php')) {
    require __DIR__.'/public_download.php';
}

if (file_exists(__DIR__.'/public.php')) {
    require __DIR__.'/public.php';
}
