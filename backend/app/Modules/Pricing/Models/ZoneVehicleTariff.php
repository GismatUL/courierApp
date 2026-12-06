<?php

namespace App\Modules\Pricing\Models;

use App\Modules\Website\Enums\Vehicle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Prices of one vehicle class inside one price zone. Same fields as VehicleTariff plus the km the base price covers. */
#[Fillable(['pricing_zone_id', 'vehicle', 'base', 'included_km', 'per_km', 'per_stop', 'per_wait_min', 'per_kg', 'free_kg', 'max_kg', 'status'])]
class ZoneVehicleTariff extends Model
{
    protected $attributes = ['status' => true, 'included_km' => 0, 'free_kg' => 5];

    protected function casts(): array
    {
        return [
            'vehicle' => Vehicle::class,
            'base' => 'decimal:2', 'included_km' => 'decimal:2', 'per_km' => 'decimal:2', 'per_stop' => 'decimal:2',
            'per_wait_min' => 'decimal:2', 'per_kg' => 'decimal:2', 'free_kg' => 'decimal:2', 'max_kg' => 'decimal:2',
            'status' => 'boolean',
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(PricingZone::class, 'pricing_zone_id');
    }
}
