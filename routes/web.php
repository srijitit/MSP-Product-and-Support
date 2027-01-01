<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\UpiPaymentVerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.login');
});

Route::get('/admin/login', [AdminController::class, 'showLogin'])
    ->name('admin.login');

Route::post('/admin/login', [AdminController::class, 'login'])
    ->name('admin.login.submit');

Route::middleware('admin.session')->group(function () {
    Route::post('/admin/logout', [AdminController::class, 'logout'])
        ->name('admin.logout');

    Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])
        ->name('admin.dashboard');

    Route::get('/admin/settings', [AdminController::class, 'settings'])
        ->name('admin.settings');

    Route::post('/admin/settings', [AdminController::class, 'updateSettings'])
        ->name('admin.settings.update');

    Route::get('/admin/qr-codes', [QrCodeController::class, 'index'])
        ->name('admin.qr-codes');

    Route::post('/admin/qr-codes', [QrCodeController::class, 'store'])
        ->name('admin.qr-codes.store');

    Route::delete('/admin/qr-codes/{qrCodeAsset}', [QrCodeController::class, 'destroy'])
        ->name('admin.qr-codes.destroy');

    Route::get('/admin/orders', [AdminController::class, 'orders'])
        ->name('admin.orders');

    Route::post('/admin/orders/{order}/status', [AdminController::class, 'updateOrderStatus'])
        ->name('admin.orders.status');

    Route::post('/admin/orders/{order}/upi/verify', [UpiPaymentVerificationController::class, 'verify'])
        ->name('admin.orders.upi.verify');

    Route::get('/admin/categories', [CategoryController::class, 'index'])
        ->name('admin.categories');

    Route::get('/admin/categories/create', [CategoryController::class, 'create'])
        ->name('admin.categories.create');

    Route::post('/admin/categories', [CategoryController::class, 'store'])
        ->name('admin.categories.store');

    Route::get('/admin/categories/{category}/edit', [CategoryController::class, 'edit'])
        ->name('admin.categories.edit');

    Route::put('/admin/categories/{category}', [CategoryController::class, 'update'])
        ->name('admin.categories.update');

    Route::delete('/admin/categories/{category}', [CategoryController::class, 'destroy'])
        ->name('admin.categories.destroy');

    Route::get('/admin/menu', [MenuController::class, 'index'])
        ->name('admin.menu');
    Route::get('/admin/menu/create', [MenuController::class, 'create'])
        ->name('admin.menu.create');

    Route::post('/admin/menu', [MenuController::class, 'store'])
        ->name('admin.menu.store');

    Route::get('/admin/menu/{menu}/edit', [MenuController::class, 'edit'])
        ->name('admin.menu.edit');

    Route::put('/admin/menu/{menu}', [MenuController::class, 'update'])
        ->name('admin.menu.update');

    Route::patch('/admin/menu/{menu}/availability', [MenuController::class, 'toggleAvailability'])
        ->name('admin.menu.availability');

    Route::patch('/admin/menu/{menu}/archive', [MenuController::class, 'archive'])
        ->name('admin.menu.archive');

    Route::patch('/admin/menu/{menu}/restore', [MenuController::class, 'restore'])
        ->name('admin.menu.restore');
});
