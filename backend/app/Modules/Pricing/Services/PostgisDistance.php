<?php

namespace App\Modules\Pricing\Services;

use Illuminate\Support\Facades\DB;

/**
 * Straight-line (geodesic) distance from PostGIS, ST_Distance on geography, multiplied by the road factor that
 * staff set on the tariffs page, because roads are longer than the straight line. A leg whose ends could not be
 * located falls back to the placeholder estimate.
 */
class PostgisDistance implements DistanceProvider
{
    public function __construct(private readonly PricingRules $rules) {}

    public function kilometres(array $points): float
    {
        $legs = [];
        $km = 0.0;

        for ($i = 1; $i < count($points); $i++) {
            [$from, $to] = [$points[$i - 1], $points[$i]];

            if ($from->located() && $to->located()) {
                $legs[] = [$from->lng, $from->lat, $to->lng, $to->lat];
            } else {
                $km += PlaceholderDistance::leg($from->address, $to->address);
            }
        }

        if ($legs !== []) {
            $km += $this->straightKm($legs) * $this->rules->roadFactor();
        }

        return round($km, 1);
    }

    /** @param list<array{0: float, 1: float, 2: float, 3: float}> $legs [from lng, from lat, to lng, to lat] */
    private function straightKm(array $legs): float
    {
        $array = fn (int $column) => '{'.implode(',', array_map(fn ($leg) => sprintf('%.6F', $leg[$column]), $legs)).'}';

        $metres = DB::selectOne(
            'select coalesce(sum(ST_Distance(
                ST_SetSRID(ST_MakePoint(a_lng, a_lat), 4326)::geography,
                ST_SetSRID(ST_MakePoint(b_lng, b_lat), 4326)::geography
            )), 0) as metres
            from unnest(?::float8[], ?::float8[], ?::float8[], ?::float8[]) as leg(a_lng, a_lat, b_lng, b_lat)',
            [$array(0), $array(1), $array(2), $array(3)],
        )->metres;

        return (float) $metres / 1000;
    }
}
