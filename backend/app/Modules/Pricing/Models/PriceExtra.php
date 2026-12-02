<?php

namespace App\Modules\Pricing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A paid extra of an order; the codes are fixed (QuoteService knows them), staff edit label, price and status. */
#[Fillable(['code', 'label', 'price', 'status'])]
class PriceExtra extends Model
{
    public const DOOR_TO_DOOR = 'door_to_door';

    public const LOADER = 'loader';

    public const THERMAL_BAG = 'thermal_bag';

    public const SMS = 'sms';

    protected $attributes = ['status' => true];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'status' => 'boolean'];
    }
}
