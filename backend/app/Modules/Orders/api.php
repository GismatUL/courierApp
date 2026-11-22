<?php

use App\Modules\Clients\Http\Middleware\ValidateClientSession;
use App\Modules\Orders\Http\Controllers\OrderController;
use App\Modules\Orders\Http\Controllers\TrackingController;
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

Route::middleware(['auth:sanctum', ValidateClientSession::class])->prefix('orders')->name('orders.')->group(function () {
    Route::get('/{trackingId}/proof', [TrackingController::class, 'proof'])->where('trackingId', '#?[A-Za-z0-9]{10}')->name('proof');
    Route::post('/{trackingId}/rating', [TrackingController::class, 'rate'])->where('trackingId', '#?[A-Za-z0-9]{10}')->middleware('throttle:client-orders')->name('rating');
});

// Public tracking (shared links, the recipient): limited data unless the signed-in owner asks.
Route::get('/track/{trackingId}', [TrackingController::class, 'show'])->where('trackingId', '#?[A-Za-z0-9]{10}')
    ->middleware('throttle:tracking')->name('track');
