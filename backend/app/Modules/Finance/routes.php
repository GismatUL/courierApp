<?php

use App\Modules\Finance\Http\FinanceFileController;
use App\Modules\Finance\Livewire;
use Illuminate\Support\Facades\Route;

// Hesablar (spec §8.1–8.4) and invoices (§6.5). Loaded by FinanceServiceProvider under /admin, name "admin.", "web" middleware.

Route::middleware(['auth', 'active'])->group(function () {
    Route::livewire('/accounts', Livewire\Accounts::class)->name('accounts.index')->can('account_read');
    Route::livewire('/incomes', Livewire\Incomes::class)->name('incomes.index')->can('income_read');
    Route::livewire('/expenses', Livewire\Expenses::class)->name('expenses.index')->can('expense_read');
    Route::livewire('/bank-transactions', Livewire\BankTransactions::class)->name('bank-transactions.index')->can('bank_transaction_read');
    Route::get('/bank-transactions/export', [FinanceFileController::class, 'transactions'])->name('bank-transactions.export')->can('bank_transaction_read');

    Route::get('/incomes/{income}/receipt', [FinanceFileController::class, 'incomeReceipt'])->name('incomes.receipt')->can('income_read');
    Route::get('/expenses/{expense}/receipt', [FinanceFileController::class, 'expenseReceipt'])->name('expenses.receipt')->can('expense_read');
    Route::get('/invoices/{invoice}', [FinanceFileController::class, 'invoice'])->name('invoices.show')->can('invoice_read');
});
