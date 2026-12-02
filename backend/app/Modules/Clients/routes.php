<?php

use App\Modules\Clients\Livewire;
use Illuminate\Support\Facades\Route;

// Loaded by ClientsServiceProvider under /admin, name "admin.", "web" middleware.

Route::middleware(['auth', 'active'])->group(function () {
    Route::livewire('/client-accounts', Livewire\ClientAccounts::class)->name('client-accounts.index')->can('client_account_read');
});
