<?php

namespace App\Modules\Finance\Models;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Network\Models\Hub;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Bank əməliyyatları (spec §8.4): the automatic journal, read only. A row is written for every income,
 * expense, salary payment and invoice payment, and for the delivery fee of each delivery (no account:
 * the money is still with the courier). The source is what created it, so it can be reversed.
 */
class BankTransaction extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['type' => TransactionType::class, 'amount' => 'decimal:2', 'date' => 'date'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function hub(): BelongsTo
    {
        return $this->belongsTo(Hub::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class, 'delivery_man_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
