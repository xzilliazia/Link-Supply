<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\InstantPayController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\SellerProductController;
use App\Http\Controllers\SenggolSellerController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

Route::get('/products/{product}', [ProductController::class, 'show'])
    ->where('product', '[0-9]+(?:-[a-z0-9-]+)?')
    ->name('products.show');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    // SenggolSeller Smart Matching, Active Browse, Chat & Closing
    Route::prefix('senggol')->name('senggol.')->group(function (): void {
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

    Route::middleware('can:manage-seller-products')->prefix('seller')->name('seller.')->group(function (): void {
        Route::get('/products', [SellerProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [SellerProductController::class, 'create'])->name('products.create');
        Route::post('/products', [SellerProductController::class, 'store'])->name('products.store');
    });

    // Buyer Subscription & Market Price Analytics
    Route::prefix('subscription')->name('subscription.')->group(function (): void {
        Route::get('/', [SubscriptionController::class, 'index'])->name('index');
        Route::post('/', [SubscriptionController::class, 'store'])->name('store');
    });

    // Session-aware Checkout Order Creation (needed for InstantPay user config)
    Route::post('/checkout/orders', [CheckoutController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('checkout.orders.store');
    Route::get('/orders/{orderNumber}', [CheckoutController::class, 'showOrder'])
        ->name('orders.show');
    Route::get('/orders', [CheckoutController::class, 'orders'])
        ->name('orders.index');
    Route::post('/orders/{orderNumber}/cancel', [CheckoutController::class, 'cancelOrder'])
        ->middleware('throttle:10,1')
        ->name('orders.cancel');

    // InstantPay Recurring Escrow
    Route::prefix('instant-pay')->name('instant-pay.')->group(function (): void {
        Route::get('/', [InstantPayController::class, 'index'])->name('index');
        Route::post('/settings', [InstantPayController::class, 'updateSettings'])->name('settings.update');
        Route::get('/suppliers', [InstantPayController::class, 'searchSuppliers'])->name('suppliers');
        Route::post('/schedules', [InstantPayController::class, 'storeSchedule'])->name('schedules.store');
        Route::post('/schedules/{schedule}/pay', [InstantPayController::class, 'pay'])->name('schedules.pay');
        Route::post('/transactions/{transaction}/confirm-delivery', [InstantPayController::class, 'confirmDelivery'])->name('transactions.confirm-delivery');
    });

    // In-App Notification Feed (Session)
    Route::get('/notifications/feed', [NotificationController::class, 'index'])->name('notifications.feed');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});

Route::middleware(['auth', 'can:manage-products'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::resource('products', ProgramController::class);
});

// Keep legacy URL working as a redirect
Route::redirect('/payment.html', '/checkout');
