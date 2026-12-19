<?php

namespace App\Shared\Maps;

/**
 * Address lookup in Azerbaijan. The bound implementation comes from config('services.maps.provider'):
 * "photon" (free, OpenStreetMap data; the public server or a self-hosted one) or "none". A paid provider
 * (Google, Yandex, …) implements this interface and is added to AppServiceProvider.
 */
interface AddressSearch
{
    /** Suggestions while the visitor types, best first. @return list<Place> */
    public function suggest(string $query, int $limit = 6): array;

    /** The best match of a typed address that was not chosen from the suggestions, or null. */
    public function locate(string $address): ?Place;

    /** The nearest address of a point chosen on the map (for its label), or null. */
    public function reverse(float $lat, float $lng): ?Place;
}
