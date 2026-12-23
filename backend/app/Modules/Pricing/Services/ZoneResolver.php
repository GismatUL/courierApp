<?php

namespace App\Modules\Pricing\Services;

use App\Modules\Pricing\Models\PricingZone;

/** Finds the active price zone that covers a point; where zones overlap, the highest level wins (between stops in different zones the price decides: QuoteService). */
class ZoneResolver
{
    /** True once at least one active zone is drawn; until then quotes use the vehicle tariffs. */
    public function enabled(): bool
    {
        return PricingZone::query()->active()->whereNotNull('area')->exists();
    }

    public function at(float $lat, float $lng): ?PricingZone
    {
        return PricingZone::query()
            ->active()
            ->whereNotNull('area')
            ->whereRaw('ST_Covers(area, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography)', [$lng, $lat])
            ->orderByDesc('level')
            ->orderBy('id')
            ->first();
    }
}
