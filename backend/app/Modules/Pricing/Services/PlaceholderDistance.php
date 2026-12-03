<?php

namespace App\Modules\Pricing\Services;

/**
 * Estimate for a leg whose addresses could not be located (no suggestion chosen, the maps provider down or off):
 * the formula the frontend used (lib/pricing.ts estimateKm), 3–24 km derived from the two address strings.
 * Deterministic, so a quote and the order agree.
 */
class PlaceholderDistance implements DistanceProvider
{
    public function kilometres(array $points): float
    {
        $km = 0.0;

        for ($i = 1; $i < count($points); $i++) {
            $km += self::leg($points[$i - 1]->address, $points[$i]->address);
        }

        return $km;
    }

    public static function leg(string $from, string $to): float
    {
        $from = trim($from);
        $to = trim($to);

        if ($from === '' || $to === '') {
            return 0.0;
        }

        return (float) (3 + array_sum(array_map(mb_ord(...), mb_str_split($from.$to))) % 22);
    }
}
