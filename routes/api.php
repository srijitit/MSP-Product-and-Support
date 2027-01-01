<?php

use App\Http\Controllers\Api\AdminCustomerApiController;
use App\Http\Controllers\Api\AdminMenuApiController;
use App\Http\Controllers\Api\AdminMenuCatalogController;
use App\Http\Controllers\Api\BrandSettingsController;
use App\Http\Controllers\Api\CartApiController;
use App\Http\Controllers\Api\CategoryApiController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\MenuApiController;
use App\Http\Controllers\Api\OrderApiController;
use App\Http\Controllers\Api\UpiPaymentClaimController;
use Illuminate\Support\Facades\Route;

Route::post('/customer/register', [CustomerAuthController::class, 'register']);
Route::post('/customer/login', [CustomerAuthController::class, 'login']);
Route::post('/customer/logout', [CustomerAuthController::class, 'logout']);

Route::get('/brand-settings', [BrandSettingsController::class, 'show']);

Route::get('/categories', [CategoryApiController::class, 'index']);
Route::get('/categories/{category}', [CategoryApiController::class, 'show']);

Route::get('/menu', [MenuApiController::class, 'index']);
Route::get('/menu/{menu}', [MenuApiController::class, 'show']);

Route::get('/cart', [CartApiController::class, 'index']);
Route::post('/cart/add', [CartApiController::class, 'add']);
Route::post('/cart/remove', [CartApiController::class, 'remove']);
Route::post('/cart/clear', [CartApiController::class, 'clear']);

Route::get('/orders', [OrderApiController::class, 'index']);
Route::post('/orders', [OrderApiController::class, 'store']);
Route::get('/orders/{order}', [OrderApiController::class, 'show']);
Route::post('/orders/{order}/upi-claim', [UpiPaymentClaimController::class, 'store']);

Route::prefix('admin')->middleware(['web', 'admin.api'])->group(function () {
    Route::get('/customers', [AdminCustomerApiController::class, 'index']);
    Route::get('/customers/{customer}', [AdminCustomerApiController::class, 'show']);

    Route::post('/menus/import', [AdminMenuCatalogController::class, 'import'])
        ->name('admin.menus.import');
    Route::get('/menus/export', [AdminMenuCatalogController::class, 'export'])
        ->name('admin.menus.export');
    Route::apiResource('/menus', AdminMenuApiController::class);
    Route::patch('/menus/{menu}/stock', [AdminMenuApiController::class, 'updateStock']);
    Route::patch('/menus/{menu}/restore', [AdminMenuApiController::class, 'restore']);
});
