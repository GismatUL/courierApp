<?php

namespace App\Modules\Clients\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One balance movement. Written only by Clients\Services\Wallet. */
class WalletTransaction extends Model
{
    public const TYPES = ['top_up' => 'Balans artırılması', 'order' => 'Sifariş ödənişi', 'refund' => 'Geri qaytarma', 'adjustment' => 'Düzəliş'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'balance_after' => 'decimal:2'];
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
