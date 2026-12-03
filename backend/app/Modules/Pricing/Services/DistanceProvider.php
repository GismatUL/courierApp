<?php

namespace App\Modules\Pricing\Services;

/**
 * Distance of a route in km. Bound to PostgisDistance (straight line × road factor); a routing provider
 * (OSRM, Google, …) can implement this later for real road distances.
 */
interface DistanceProvider
{
    /** @param list<RoutePoint> $points pickup first, then the drop-offs in order */
    public function kilometres(array $points): float;
}
