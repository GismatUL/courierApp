<?php

namespace App\Modules\Pricing\Services;

/**
 * Fake distance until a maps API is wired in: the same formula the frontend used (lib/pricing.ts estimateKm),
 * 3–24 km per leg derived from the two address strings. Deterministic, so a quote and the order agree.
 */
class PlaceholderDistance implements DistanceProvider
{
    public function kilometres(array $addresses): float
    {
        $km = 0;

        for ($i = 1; $i < count($addresses); $i++) {
            $from = trim($addresses[$i - 1]);
            $to = trim($addresses[$i]);

            if ($from !== '' && $to !== '') {
                $seed = array_sum(array_map(mb_ord(...), mb_str_split($from.$to)));
                $km += 3 + $seed % 22;
            }
        }

        return (float) $km;
    }
}
