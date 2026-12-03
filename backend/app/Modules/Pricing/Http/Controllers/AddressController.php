<?php

namespace App\Modules\Pricing\Http\Controllers;

use App\Modules\Pricing\Http\Requests\AddressSearchRequest;
use App\Shared\Maps\AddressSearch;
use App\Shared\Maps\Place;
use App\Shared\Maps\PlaceToken;
use Illuminate\Http\JsonResponse;

/** GET /api/v1/places?q= : real addresses in Azerbaijan while the visitor types (calculator, order form). */
class AddressController
{
    public function __invoke(AddressSearchRequest $request, AddressSearch $search): JsonResponse
    {
        return response()->json(['data' => array_map(fn (Place $place) => [
            // sent back as stops[].place_id with exactly this label as the address
            'id' => PlaceToken::issue($place),
            'label' => $place->label(),
            'title' => $place->title,
            'subtitle' => $place->subtitle,
            'lat' => $place->lat,
            'lng' => $place->lng,
        ], $search->suggest($request->validated('q')))]);
    }
}
