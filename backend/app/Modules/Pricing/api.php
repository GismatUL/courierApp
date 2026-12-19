<?php

use App\Modules\Pricing\Http\Controllers\AddressController;
use App\Modules\Pricing\Http\Controllers\PricingController;
use Illuminate\Support\Facades\Route;

// Loaded by PricingServiceProvider under /api/v1, name "api.", "api" middleware.

Route::get('/tariffs', [PricingController::class, 'tariffs'])->name('tariffs.index');
// The calculator re-quotes as the visitor types (debounced), so the default API limit applies.
Route::post('/quote', [PricingController::class, 'quote'])->name('quote');
Route::get('/places', AddressController::class)->middleware('throttle:address-search')->name('places.search');
Route::get('/places/pin', [AddressController::class, 'pin'])->middleware('throttle:address-search')->name('places.pin');
