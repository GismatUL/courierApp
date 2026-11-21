<?php

namespace App\Modules\Orders\Models;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Orders\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One status change of an order, with who made it (client, staff user, system). Append-only. */
class OrderEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['from_status' => OrderStatus::class, 'status' => OrderStatus::class];
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class, 'delivery_man_id');
    }
}
