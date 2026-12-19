<?php

use App\Modules\Orders\Http\Controllers\OrderProofController;
use App\Modules\Orders\Livewire;
use Illuminate\Support\Facades\Route;

// Loaded by OrdersServiceProvider under /admin, name "admin.", "web" middleware.

Route::middleware(['auth', 'active'])->group(function () {
    Route::livewire('/website-orders', Livewire\Orders::class)->name('website-orders.index')->can('website_order_read');
    Route::livewire('/website-orders/create', Livewire\OrderCreate::class)->name('website-orders.create')->can('website_order_create');
    Route::livewire('/website-orders/{order}', Livewire\OrderShow::class)->whereNumber('order')->name('website-orders.show')->can('website_order_read');
    Route::get('/website-orders/{order}/proof', OrderProofController::class)->whereNumber('order')->name('website-orders.proof')->can('website_order_read');
    Route::livewire('/website-invoices', Livewire\ClientInvoices::class)->name('website-invoices.index')->can('website_invoice_read');
});
