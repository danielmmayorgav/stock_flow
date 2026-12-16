<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\SettingController;
use Illuminate\Support\Facades\Route;

// ---- Tienda pública ----
Route::prefix('public')->group(function () {
    Route::get('settings', [PublicController::class, 'settings']);
    Route::get('products', [PublicController::class, 'products']);
    Route::post('orders', [PublicController::class, 'placeOrder'])->middleware('throttle:10,1');
});

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// ---- Panel administrativo ----
Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::put('me/password', [AuthController::class, 'updatePassword']);

    Route::get('dashboard', DashboardController::class);

    Route::get('categories', [CategoryController::class, 'index']);
    Route::post('categories', [CategoryController::class, 'store']);
    Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

    Route::get('products', [ProductController::class, 'index']);
    Route::post('products', [ProductController::class, 'store']);
    Route::get('products/{product}', [ProductController::class, 'show']);
    Route::post('products/{product}', [ProductController::class, 'update']); // multipart
    Route::patch('products/{product}/toggle', [ProductController::class, 'toggle']);
    Route::delete('products/{product}', [ProductController::class, 'destroy']);

    Route::get('inventory/movements', [InventoryController::class, 'movements']);
    Route::post('inventory/movements', [InventoryController::class, 'store']);

    Route::get('sales', [SaleController::class, 'index']);
    Route::post('sales', [SaleController::class, 'store']);
    Route::get('sales/{sale}', [SaleController::class, 'show']);
    Route::post('sales/{sale}/void', [SaleController::class, 'void']);

    Route::apiResource('expenses', ExpenseController::class)->except('show');

    Route::get('cash', [CashController::class, 'history']);
    Route::get('cash/{date}', [CashController::class, 'show']);
    Route::put('cash/{date}', [CashController::class, 'update']);
    Route::post('cash/{date}/close', [CashController::class, 'close'])->name('cash.close');
    Route::post('cash/{date}/reopen', [CashController::class, 'reopen']);

    Route::get('reports', [ReportController::class, 'index']);
    Route::get('reports/{year}/{month}', [ReportController::class, 'show'])->whereNumber(['year', 'month']);
    Route::post('reports/{year}/{month}', [ReportController::class, 'regenerate'])->whereNumber(['year', 'month']);

    Route::get('orders', [OrderController::class, 'index']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::post('orders/{order}/deliver', [OrderController::class, 'deliver']);

    Route::get('settings', [SettingController::class, 'show']);
    Route::put('settings', [SettingController::class, 'update']);
});
