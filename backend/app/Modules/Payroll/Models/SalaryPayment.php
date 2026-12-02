<?php

namespace App\Modules\Payroll\Models;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Models\Account;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Əməkhaqqı ödənişi (spec §8.5 /admin/salarys). Created and deleted only through SalaryService. */
class SalaryPayment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['month' => 'date', 'date' => 'date', 'amount' => 'decimal:2'];
    }

    public function generate(): BelongsTo
    {
        return $this->belongsTo(SalaryGenerate::class, 'salary_generate_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
