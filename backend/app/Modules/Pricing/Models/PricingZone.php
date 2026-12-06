<?php

namespace App\Modules\Pricing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A price zone of the website calculator: an area on the map (PostGIS geography) and a tariff per vehicle class.
 * The area column is written and read only through ZoneArea, never mass-assigned.
 */
#[Fillable(['name', 'level', 'color', 'note', 'status'])]
class PricingZone extends Model
{
    protected $attributes = ['status' => true, 'level' => 1, 'color' => '#2563EB'];

    /** The geography column is never loaded as raw WKB; select it with withGeoJson(). */
    protected $hidden = ['area'];

    protected function casts(): array
    {
        return ['level' => 'integer', 'status' => 'boolean'];
    }

    public function tariffs(): HasMany
    {
        return $this->hasMany(ZoneVehicleTariff::class);
    }

    /** Every column except the raw geography, plus the area as a GeoJSON string in "geojson" (null when not drawn). */
    public function scopeWithGeoJson(Builder $query): Builder
    {
        return $query->select([
            'pricing_zones.id', 'pricing_zones.name', 'pricing_zones.level', 'pricing_zones.color',
            'pricing_zones.note', 'pricing_zones.status', 'pricing_zones.created_at', 'pricing_zones.updated_at',
            DB::raw('ST_AsGeoJSON(pricing_zones.area, 6) as geojson'),
        ]);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('pricing_zones.status', true);
    }

    public function deletionBlocker(): ?string
    {
        return null;
    }
}
