<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\CategoriesApiController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\InstantPayController;
use App\Http\Controllers\LogisticsApiController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductsApiController;
use App\Http\Controllers\SellerProductController;
use App\Http\Controllers\SenggolSellerController;
use App\Http\Controllers\SubscriptionController;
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
Route::get('/logistics', [LogisticsApiController::class, 'index'])->name('api.logistics.index');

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

Route::middleware(AuthenticateJwt::class)->group(function (): void {
    // SenggolSeller API
    Route::prefix('senggol')->name('api.senggol.')->group(function (): void {
        Route::get('/', [SenggolSellerController::class, 'index'])->name('index');
        Route::post('/demands', [SenggolSellerController::class, 'storeDemand'])->name('demands.store');
        Route::post('/demands/{demand}/accept', [SenggolSellerController::class, 'acceptDemand'])->name('demands.accept');
        Route::post('/matches/{match}/accept', [SenggolSellerController::class, 'acceptOffer'])->name('matches.accept');
        Route::post('/matches/{match}/ignore', [SenggolSellerController::class, 'ignoreOffer'])->name('matches.ignore');
        Route::post('/matches/{match}/select', [SenggolSellerController::class, 'selectSupplier'])->name('matches.select');
        Route::get('/matches/{match}', [SenggolSellerController::class, 'showMatch'])->name('matches.show');
        Route::post('/matches/{match}/messages', [SenggolSellerController::class, 'sendMessage'])->name('matches.messages.store');
        Route::post('/matches/{match}/agreement', [SenggolSellerController::class, 'updateAgreement'])->name('matches.agreement');
        Route::post('/matches/{match}/close', [SenggolSellerController::class, 'closeDeal'])->name('matches.close');
    });

    Route::post('/seller/products', [SellerProductController::class, 'store'])->name('api.seller.products.store');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('api.notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('api.notifications.read');

    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('api.subscription.index');
    Route::post('/subscription', [SubscriptionController::class, 'store'])->name('api.subscription.store');
    Route::get('/analytics/market-prices', [SubscriptionController::class, 'analytics'])->name('api.analytics.market-prices');

    Route::prefix('instant-pay')->name('api.instant-pay.')->group(function (): void {
        Route::get('/', [InstantPayController::class, 'index'])->name('index');
        Route::post('/settings', [InstantPayController::class, 'updateSettings'])->name('settings.update');
        Route::get('/suppliers', [InstantPayController::class, 'searchSuppliers'])->name('suppliers');
        Route::post('/schedules', [InstantPayController::class, 'storeSchedule'])->name('schedules.store');
        Route::post('/schedules/{schedule}/pay', [InstantPayController::class, 'pay'])->name('schedules.pay');
        Route::post('/transactions/{transaction}/confirm-delivery', [InstantPayController::class, 'confirmDelivery'])->name('transactions.confirm-delivery');
    });
});
