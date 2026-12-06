<?php

use App\Modules\Pricing\Livewire;
use Illuminate\Support\Facades\Route;

// Loaded by PricingServiceProvider under /admin, name "admin.", "web" middleware.

Route::middleware(['auth', 'active'])->group(function () {
    Route::livewire('/tariffs', Livewire\Tariffs::class)->name('tariffs.index')->can('pricing_read');
    Route::livewire('/pricing-zones', Livewire\PricingZones::class)->name('pricing-zones.index')->can('pricing_read');
    Route::livewire('/pricing-zones/{zone}', Livewire\PricingZoneEdit::class)->name('pricing-zones.edit')->can('pricing_read');
    Route::livewire('/promo-codes', Livewire\PromoCodes::class)->name('promo-codes.index')->can('promo_code_read');
});
