<?php

namespace App\Modules\Pricing\Services;

/**
 * Road distance of a route. The maps provider is not chosen yet (Google / Yandex / OSRM), so the bound
 * implementation is PlaceholderDistance; bind a real one in PricingServiceProvider when it is.
 */
interface DistanceProvider
{
    /** @param list<string> $addresses pickup first, then the drop-offs in order */
    public function kilometres(array $addresses): float;
}
