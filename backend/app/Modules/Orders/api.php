<?php

use App\Modules\Clients\Http\Middleware\ValidateClientSession;
use App\Modules\Orders\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

// Loaded by OrdersServiceProvider under /api/v1, name "api.", "api" middleware.

Route::middleware(['auth:sanctum', ValidateClientSession::class])->prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::get('/stats', [OrderController::class, 'stats'])->name('stats');
    Route::get('/export', [OrderController::class, 'export'])->middleware('throttle:client-orders')->name('export');
    Route::post('/', [OrderController::class, 'store'])->middleware('throttle:client-orders')->name('store');
    Route::get('/{trackingId}', [OrderController::class, 'show'])->where('trackingId', '#?[A-Za-z0-9]{10}')->name('show');
    Route::post('/{trackingId}/cancel', [OrderController::class, 'cancel'])->where('trackingId', '#?[A-Za-z0-9]{10}')->name('cancel');
});
