<?php

namespace App\Modules\Pricing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One use of a promo code by an order. Written when an order is placed (Orders module, step 5). */
#[Fillable(['promo_code_id', 'client_account_id', 'order_id', 'discount'])]
class PromoRedemption extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['discount' => 'decimal:2'];
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }
}
