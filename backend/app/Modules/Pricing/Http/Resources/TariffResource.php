<?php

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Models\VehicleTariff;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/** @mixin VehicleTariff */
class TariffResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'vehicle' => $this->vehicle->value,
            'label' => $this->vehicle->label(),
            ...$this->only(['base', 'per_km', 'per_stop', 'per_wait_min', 'per_kg', 'free_kg', 'max_kg']),
        ];
    }
}
