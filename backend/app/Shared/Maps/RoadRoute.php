<?php

namespace App\Shared\Maps;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The driving path between points, for drawing on a map (prices do not use it). Asks an OSRM server
 * (config services.maps.osrm_url, the "routing" profile of docker/production/compose.yaml). The public OSRM demo
 * server is for non-commercial use only, so there is no default.
 */
class RoadRoute
{
    /**
     * @param  list<array{lat: float, lng: float}>  $points
     * @return list<array{0: float, 1: float}>|null [lat, lng] pairs; null when there is no server, answer or road
     */
    public function path(array $points): ?array
    {
        $url = (string) config('services.maps.osrm_url');

        if ($url === '' || count($points) < 2) {
            return null;
        }

        $coordinates = implode(';', array_map(fn (array $p) => sprintf('%.5F,%.5F', $p['lng'], $p['lat']), $points));
        $key = 'osrm:v1:'.sha1($coordinates);

        if (is_array($cached = Cache::get($key))) {
            return $cached;
        }

        try {
            $response = Http::baseUrl($url)->acceptJson()->connectTimeout(1)->timeout(4)
                ->get("/route/v1/driving/{$coordinates}", ['overview' => 'simplified', 'geometries' => 'geojson']);
        } catch (ConnectionException $e) {
            Log::warning('OSRM unreachable: '.$e->getMessage());

            return null;
        }

        $line = $response->successful() ? $response->json('routes.0.geometry.coordinates') : null;

        if (! is_array($line) || count($line) < 2) {
            Log::warning('OSRM answered '.$response->status().' without a route');

            return null;
        }

        $path = array_map(fn (array $c) => [(float) $c[1], (float) $c[0]], $line);
        Cache::put($key, $path, now()->addDay());

        return $path;
    }
}
