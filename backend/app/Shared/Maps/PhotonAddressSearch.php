<?php

namespace App\Shared\Maps;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Photon (https://photon.komoot.io, OpenStreetMap data): free and built for search-as-you-type, unlike
 * Nominatim, whose public usage policy forbids autocomplete. The public server is fair-use only, so answers
 * are cached; set PHOTON_URL to a self-hosted instance when traffic grows.
 * Results are limited to Azerbaijan and ranked near Baku.
 */
class PhotonAddressSearch implements AddressSearch
{
    /** minLon, minLat, maxLon, maxLat of Azerbaijan. */
    private const BBOX = '44.76,38.39,50.63,41.91';

    private const BAKU = ['lat' => 40.4093, 'lon' => 49.8671];

    public function __construct(private readonly string $url) {}

    public function suggest(string $query, int $limit = 6): array
    {
        $query = trim(preg_replace('/\s+/u', ' ', $query));

        if (mb_strlen($query) < 3) {
            return [];
        }

        $key = 'photon:'.$limit.':'.sha1(mb_strtolower($query));

        // Cached as plain arrays: the cache does not unserialize objects of classes it does not allow.
        $rows = Cache::remember($key, now()->addDay(), fn () => $this->search($query, $limit)) ?? [];

        return array_map(fn (array $row) => new Place(...$row), $rows);
    }

    public function locate(string $address): ?Place
    {
        return $this->suggest($address, 1)[0] ?? null;
    }

    /** @return list<array{title: string, subtitle: ?string, lat: float, lng: float}>|null null when Photon could not be reached (not cached) */
    private function search(string $query, int $limit): ?array
    {
        try {
            $response = Http::baseUrl($this->url)
                ->withUserAgent(config('app.name').' address search')
                ->acceptJson()
                ->timeout(4)
                ->get('/api/', ['q' => $query, 'limit' => $limit + 4, 'bbox' => self::BBOX, ...self::BAKU]);
        } catch (ConnectionException $e) {
            Log::warning('Photon unreachable: '.$e->getMessage());

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Photon answered '.$response->status());

            return null;
        }

        $places = [];

        foreach ((array) $response->json('features') as $feature) {
            $place = $this->place((array) ($feature['properties'] ?? []), (array) ($feature['geometry']['coordinates'] ?? []));

            // Bus stops and duplicates of the same label add noise to the list.
            if ($place !== null && ! isset($places[$place->label()])) {
                $places[$place->label()] = $place;
            }
        }

        return array_map(fn (Place $p) => ['title' => $p->title, 'subtitle' => $p->subtitle, 'lat' => $p->lat, 'lng' => $p->lng], array_slice(array_values($places), 0, $limit));
    }

    private function place(array $p, array $coordinates): ?Place
    {
        if (($p['countrycode'] ?? null) !== 'AZ' || count($coordinates) !== 2 || ($p['osm_value'] ?? null) === 'bus_stop') {
            return null;
        }

        $street = trim(($p['street'] ?? '').' '.($p['housenumber'] ?? ''));
        $name = $p['name'] ?? null;
        $title = $name ?? ($street !== '' ? $street : null);

        if ($title === null) {
            return null;
        }

        $parts = array_filter([$name !== null && $street !== '' ? $street : null, $p['district'] ?? null, $p['city'] ?? $p['county'] ?? $p['state'] ?? null]);
        $subtitle = implode(', ', array_unique($parts));

        return new Place(mb_substr($title, 0, 200), $subtitle === '' ? null : mb_substr($subtitle, 0, 250), (float) $coordinates[1], (float) $coordinates[0]);
    }
}
