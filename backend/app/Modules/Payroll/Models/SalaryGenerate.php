<?php

namespace App\Modules\Payroll\Models;

use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Əmək haqqı yaradın (spec §8.5): one calculated salary per user and month. Changed only through SalaryService. */
class SalaryGenerate extends Model
{
    public const STATUSES = ['unpaid' => 'Ödənilməmiş', 'paid' => 'Ödənilmiş'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['month' => 'date', 'salary' => 'decimal:2', 'bonus' => 'decimal:2', 'amount' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalaryPayment::class);
    }
}
