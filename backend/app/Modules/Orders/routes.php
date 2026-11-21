<?php

use App\Modules\Orders\Livewire;
use Illuminate\Support\Facades\Route;

// Loaded by OrdersServiceProvider under /admin, name "admin.", "web" middleware.

Route::middleware(['auth', 'active'])->group(function () {
    Route::livewire('/website-orders', Livewire\Orders::class)->name('website-orders.index')->can('website_order_read');
    Route::livewire('/website-orders/{order}', Livewire\OrderShow::class)->whereNumber('order')->name('website-orders.show')->can('website_order_read');
});
