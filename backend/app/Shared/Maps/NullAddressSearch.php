<?php

namespace App\Shared\Maps;

/** MAPS_PROVIDER=none (tests, offline): nothing is found, so distances fall back to the placeholder estimate. */
class NullAddressSearch implements AddressSearch
{
    public function suggest(string $query, int $limit = 6): array
    {
        return [];
    }

    public function locate(string $address): ?Place
    {
        return null;
    }

    public function reverse(float $lat, float $lng): ?Place
    {
        return null;
    }
}
