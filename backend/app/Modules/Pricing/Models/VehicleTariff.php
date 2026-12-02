<?php

namespace App\Modules\Pricing\Models;

use App\Modules\Website\Enums\Vehicle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Price list of one vehicle class (Figma 08 · Tariflər). One row per Vehicle case. */
#[Fillable(['vehicle', 'base', 'per_km', 'per_stop', 'per_wait_min', 'per_kg', 'free_kg', 'max_kg', 'position', 'status'])]
class VehicleTariff extends Model
{
    protected $attributes = ['status' => true, 'position' => 0, 'free_kg' => 5];

    protected function casts(): array
    {
        return [
            'vehicle' => Vehicle::class,
            'base' => 'decimal:2', 'per_km' => 'decimal:2', 'per_stop' => 'decimal:2', 'per_wait_min' => 'decimal:2',
            'per_kg' => 'decimal:2', 'free_kg' => 'decimal:2', 'max_kg' => 'decimal:2',
            'status' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true)->orderBy('position')->orderBy('id');
    }
}
