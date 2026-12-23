<?php

use App\Modules\Clients\Http\Middleware\SessionOnly;
use App\Modules\Clients\Http\Middleware\ValidateClientSession;
use App\Modules\Orders\Http\Controllers\InvoiceController;
use App\Modules\Orders\Http\Controllers\OrderController;
use App\Modules\Orders\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

// Loaded by OrdersServiceProvider under /api/v1, name "api.", "api" middleware.

Route::middleware(['auth:sanctum', ValidateClientSession::class])->prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])->middleware('client.can:orders.read')->name('index');
    Route::get('/stats', [OrderController::class, 'stats'])->middleware('client.can:orders.read')->name('stats');
    Route::get('/export', [OrderController::class, 'export'])->middleware(['client.can:orders.read', 'throttle:client-orders'])->name('export');
    Route::post('/', [OrderController::class, 'store'])->middleware(['client.can:orders.write', 'throttle:client-orders'])->name('store');
    Route::get('/{trackingId}', [OrderController::class, 'show'])->where('trackingId', '#?[A-Za-z0-9]{10}')->middleware('client.can:orders.read')->name('show');
    Route::post('/{trackingId}/cancel', [OrderController::class, 'cancel'])->where('trackingId', '#?[A-Za-z0-9]{10}')->middleware('client.can:orders.write')->name('cancel');
    Route::post('/{trackingId}/pay', [OrderController::class, 'pay'])->where('trackingId', '#?[A-Za-z0-9]{10}')->middleware(['client.can:orders.write', 'throttle:client-orders'])->name('pay');
});

Route::middleware(['auth:sanctum', ValidateClientSession::class])->prefix('orders')->name('orders.')->group(function () {
    Route::get('/{trackingId}/proof', [TrackingController::class, 'proof'])->where('trackingId', '#?[A-Za-z0-9]{10}')->middleware('client.can:orders.read')->name('proof');
    Route::post('/{trackingId}/rating', [TrackingController::class, 'rate'])->where('trackingId', '#?[A-Za-z0-9]{10}')->middleware(['client.can:orders.write', 'throttle:client-orders'])->name('rating');
});

// Orders can also be placed and read with a business API key (Authorization: Bearer kn_…).

Route::middleware(['auth:sanctum', ValidateClientSession::class, SessionOnly::class, 'client.can:invoices'])->prefix('invoices')->name('invoices.')->group(function () {
    Route::get('/', [InvoiceController::class, 'index'])->name('index');
    Route::get('/{number}', [InvoiceController::class, 'show'])->where('number', 'INV-[0-9]{6}-[0-9]{5,}')->name('show');
});

// Public tracking (shared links, the recipient): limited data unless the signed-in owner asks.
Route::get('/track/{trackingId}', [TrackingController::class, 'show'])->where('trackingId', '#?[A-Za-z0-9]{10}')
    ->middleware('throttle:tracking')->name('track');
Route::get('/track/{trackingId}/route', [TrackingController::class, 'route'])->where('trackingId', '#?[A-Za-z0-9]{10}')
    ->middleware('throttle:tracking')->name('track.route');
