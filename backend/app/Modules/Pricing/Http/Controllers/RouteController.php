<?php

namespace App\Modules\Pricing\Http\Controllers;

use App\Modules\Pricing\Http\Requests\RouteRequest;
use App\Modules\Pricing\Services\RoutePoint;
use App\Modules\Pricing\Services\RoutePoints;
use App\Shared\Maps\RoadRoute;
use Illuminate\Http\JsonResponse;

/** POST /api/v1/route: where the stops are and the road between them, for the map of the order form. */
class RouteController
{
    public function __invoke(RouteRequest $request, RoutePoints $points, RoadRoute $road): JsonResponse
    {
        $stops = array_map(
            fn (RoutePoint $p) => $p->located() ? ['lat' => $p->lat, 'lng' => $p->lng] : null,
            $points->resolve($request->validated('stops')),
        );

        return response()->json(['data' => [
            // one per stop, in order; null = not found on the map
            'stops' => $stops,
            // [lat, lng] along the roads; null = unknown (the website joins the stops with a straight dashed line)
            'path' => in_array(null, $stops, true) ? null : $road->path($stops),
        ]]);
    }
}
