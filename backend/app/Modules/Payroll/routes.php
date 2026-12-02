<?php

use App\Modules\Payroll\Livewire;
use Illuminate\Support\Facades\Route;

// Maaş cədvəli (spec §8.5). Loaded by PayrollServiceProvider under /admin, name "admin.", "web" middleware.

Route::middleware(['auth', 'active'])->group(function () {
    Route::livewire('/salary-generates', Livewire\SalaryGenerates::class)->name('salary-generates.index')->can('salary_generate_read');
    Route::livewire('/salary-payments', Livewire\SalaryPayments::class)->name('salary-payments.index')->can('salary_read');
});
