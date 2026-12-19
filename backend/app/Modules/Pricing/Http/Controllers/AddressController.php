<?php

namespace App\Modules\Pricing\Http\Controllers;

use App\Modules\Pricing\Http\Requests\AddressSearchRequest;
use App\Modules\Pricing\Http\Requests\PinRequest;
use App\Shared\Maps\AddressSearch;
use App\Shared\Maps\Place;
use App\Shared\Maps\PlaceToken;
use Illuminate\Http\JsonResponse;

/** Addresses for the calculator and order form: suggestions while typing and points chosen on the map. */
class AddressController
{
    public function __invoke(AddressSearchRequest $request, AddressSearch $search): JsonResponse
    {
        return response()->json(['data' => array_map(fn (Place $place) => self::suggestion($place), $search->suggest($request->validated('q')))]);
    }

    /**
     * GET /api/v1/places/pin?lat=&lng=&label= : the visitor put the pin on the map ("xəritədə seç"), e.g. because the
     * house number is not on the map. The typed text (label) is kept as the address and priced from the pin; without
     * a label the nearest known address names the point.
     */
    public function pin(PinRequest $request, AddressSearch $search): JsonResponse
    {
        $lat = round((float) $request->validated('lat'), 6);
        $lng = round((float) $request->validated('lng'), 6);
        $label = trim((string) $request->validated('label'));

        if ($label !== '') {
            $place = new Place($label, null, $lat, $lng);
        } else {
            $found = $search->reverse($lat, $lng);
            $place = $found !== null
                ? new Place($found->title, $found->subtitle, $lat, $lng)
                : new Place(sprintf('Xəritədə seçilmiş nöqtə (%.5f, %.5f)', $lat, $lng), null, $lat, $lng);
        }

        return response()->json(['data' => self::suggestion($place)]);
    }

    /** @return array<string, mixed> */
    private static function suggestion(Place $place): array
    {
        return [
            // sent back as stops[].place_id with exactly this label as the address
            'id' => PlaceToken::issue($place),
            'label' => $place->label(),
            'title' => $place->title,
            'subtitle' => $place->subtitle,
            'lat' => $place->lat,
            'lng' => $place->lng,
            'approximate' => $place->approximate,
        ];
    }
}
