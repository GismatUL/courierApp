<?php

namespace App\Modules\Pricing\Services;

use App\Shared\Maps\AddressSearch;
use App\Shared\Maps\PlaceToken;

/**
 * Coordinates of the stops: from the signed place_id of a chosen suggestion, otherwise the maps provider's best
 * match of the typed text. Coordinates sent by the browser are never used, because they set the price.
 */
class RoutePoints
{
    public function __construct(private readonly AddressSearch $search) {}

    /**
     * @param  list<array{address: string, place_id?: ?string}>  $stops
     * @return list<RoutePoint>
     */
    public function resolve(array $stops): array
    {
        return array_map(function (array $stop) {
            $address = trim($stop['address']);
            $coordinates = PlaceToken::read($stop['place_id'] ?? null, $address);

            if ($coordinates === null && ($place = $this->search->locate($address)) !== null) {
                $coordinates = ['lat' => $place->lat, 'lng' => $place->lng];
            }

            return new RoutePoint($address, $coordinates['lat'] ?? null, $coordinates['lng'] ?? null);
        }, array_values($stops));
    }
}
