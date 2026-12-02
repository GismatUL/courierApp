<?php

namespace App\Modules\Finance\Models;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Enums\Gateway;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Hesab / kassa (spec §8.1). The balance changes only through AccountLedger (row lock, never below zero);
 * the form sets the opening balance once, on create.
 */
#[Fillable(['type', 'user_id', 'gateway', 'holder_name', 'account_no', 'bank', 'branch_name', 'mobile', 'account_type', 'status'])]
class Account extends Model
{
    public const TYPES = ['admin' => 'Admin', 'user' => 'İstifadəçi'];

    public const ACCOUNT_TYPES = ['merchant' => 'Partnyor', 'personal' => 'Şəxsi'];

    protected $attributes = ['status' => true];

    protected function casts(): array
    {
        return [
            'gateway' => Gateway::class,
            'opening_balance' => 'decimal:2',
            'balance' => 'decimal:2',
            'status' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    /** "Tamerlan (Nağd)" style label for dropdowns, with the balance. */
    public function label(): string
    {
        return "{$this->holder_name} ({$this->gateway->label()}".($this->account_no ? " · {$this->account_no}" : '').') — '.number_format((float) $this->balance, 2).' ₼';
    }

    public function deletionBlocker(): ?string
    {
        return $this->transactions()->exists() || Income::where('account_id', $this->id)->exists() || Expense::where('account_id', $this->id)->exists()
            ? 'Hesab üzrə əməliyyatlar var. Əvəzinə Passiv edin.'
            : null;
    }
}
