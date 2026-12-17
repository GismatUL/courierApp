<?php

use App\Modules\Reports\Livewire\Dashboard;
use App\Modules\Reports\Livewire\Guide;
use Illuminate\Support\Facades\Route;

// Loaded by ReportsServiceProvider under /admin, name "admin.", "web" middleware.

Route::middleware(['auth', 'active'])->group(function () {
    Route::livewire('/', Dashboard::class)->name('dashboard');
    Route::livewire('/guide', Guide::class)->name('guide');
});
