<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\CategoriesApiController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ProductsApiController;
use App\Http\Middleware\AuthenticateJwt;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('api.auth.')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login');

    Route::middleware(AuthenticateJwt::class)->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/refresh', [AuthController::class, 'refresh'])->name('refresh');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});

Route::get('/categories', [CategoriesApiController::class, 'index'])->name('api.categories.index');

Route::apiResource('products', ProductsApiController::class)
    ->only(['index', 'show'])
    ->names('api.products');

Route::middleware([AuthenticateJwt::class, EnsureAdmin::class])->group(function (): void {
    Route::apiResource('products', ProductsApiController::class)
        ->only(['store', 'update', 'destroy'])
        ->names('api.products');
});

Route::post('/orders', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('api.orders.store');
