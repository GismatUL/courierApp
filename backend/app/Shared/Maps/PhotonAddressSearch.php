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
 *
 * Photon already matches ü/ı/ş/ç/ö/ğ typed as u/i/s/c/o/g, but not ə typed as e ("settar behlulzade" finds
 * nothing), so such a query is also sent with e → ə and both answers are ranked together by how well they
 * match the typed words. OpenStreetMap rarely has every house number: a typed number is kept on street results.
 */
class PhotonAddressSearch implements AddressSearch
{
    /** minLon, minLat, maxLon, maxLat of Azerbaijan. */
    private const BBOX = '44.76,38.39,50.63,41.91';

    private const BAKU = ['lat' => 40.4093, 'lon' => 49.8671];

    /** OpenStreetMap mixes languages in city names ("Baku", "Баку"): shown in Azerbaijani. */
    private const CITY_NAMES = ['Baku' => 'Bakı', 'Баку' => 'Bakı', 'Sumgait' => 'Sumqayıt', 'Сумгаит' => 'Sumqayıt', 'Ganja' => 'Gəncə', 'Гянджа' => 'Gəncə', 'Khirdalan' => 'Xırdalan', 'Хырдалан' => 'Xırdalan'];

    private const FOLD = ['ə' => 'e', 'ı' => 'i', 'ö' => 'o', 'ü' => 'u', 'ş' => 's', 'ç' => 'c', 'ğ' => 'g', 'i̇' => 'i'];

    public function __construct(private readonly string $url) {}

    public function suggest(string $query, int $limit = 6): array
    {
        $query = trim(preg_replace('/\s+/u', ' ', $query));

        if (mb_strlen($query) < 3) {
            return [];
        }

        $key = 'photon:v2:'.$limit.':'.sha1(mb_strtolower($query));

        // Cached as plain arrays: the cache does not unserialize objects of classes it does not allow.
        $rows = Cache::get($key);
        if (! is_array($rows)) {
            [$rows, $complete] = $this->search($query, $limit) ?? [[], false];
            // An answer missing one of its requests (rate limit, timeout) is used once but not kept: a
            // failed ə-variant must not leave "settar behlulzade 59" with no suggestions for a day.
            if ($complete) {
                Cache::put($key, $rows, now()->addDay());
            }
        }

        return array_map(fn (array $row) => new Place(...$row), $rows);
    }

    public function reverse(float $lat, float $lng): ?Place
    {
        $key = sprintf('photon:reverse:%.5f,%.5f', $lat, $lng);
        $row = Cache::get($key);

        if (! is_array($row)) {
            try {
                $response = Http::baseUrl($this->url)
                    ->withUserAgent(config('app.name').' address search')
                    ->acceptJson()
                    ->timeout(4)
                    ->get('/reverse', ['lat' => $lat, 'lon' => $lng, 'limit' => 1, 'radius' => 0.3]);
            } catch (ConnectionException $e) {
                Log::warning('Photon unreachable: '.$e->getMessage());

                return null;
            }

            $feature = $response->successful() ? ($response->json('features.0') ?? []) : null;
            if ($feature === null) {
                Log::warning('Photon reverse answered '.$response->status());

                return null;
            }

            $place = $feature === [] ? null : $this->place((array) ($feature['properties'] ?? []), [$lng, $lat], null);
            $row = $place === null ? [] : ['title' => $place->title, 'subtitle' => $place->subtitle, 'lat' => $lat, 'lng' => $lng];
            Cache::put($key, $row, now()->addDay());
        }

        return $row === [] ? null : new Place(...$row);
    }

    public function locate(string $address): ?Place
    {
        return $this->suggest($address, 1)[0] ?? null;
    }

    /**
     * @return array{0: list<array{title: string, subtitle: ?string, lat: float, lng: float, approximate: bool}>, 1: bool}|null
     *         [rows, every request answered]; null when Photon could not be asked at all
     */
    private function search(string $query, int $limit): ?array
    {
        $features = $this->fetch($query, $limit);
        $lower = mb_strtolower($query);
        $complete = $features !== null;

        if (str_contains($lower, 'e') && ! str_contains($lower, 'ə')) {
            $variant = $this->fetch(str_replace('e', 'ə', $lower), $limit);
            $complete = $complete && $variant !== null;
            $features = $features === null && $variant === null ? null : [...($features ?? []), ...($variant ?? [])];
        }

        if ($features === null) {
            return null;
        }

        $number = $this->houseNumber($query);
        $places = [];

        foreach ($features as $feature) {
            $place = $this->place((array) ($feature['properties'] ?? []), (array) ($feature['geometry']['coordinates'] ?? []), $number);

            // Bus stops and duplicates of the same label add noise to the list.
            if ($place !== null && ! isset($places[$place->label()])) {
                $places[$place->label()] = $place;
            }
        }

        $words = $this->words($query);
        $places = array_values($places);
        // Equally good matches: closer to Baku first (two merged answers lose Photon's own order).
        $baku = fn (Place $p) => ($p->lat - self::BAKU['lat']) ** 2 + ($p->lng - self::BAKU['lon']) ** 2;
        usort($places, fn (Place $a, Place $b) => [$this->score($b, $words), $baku($a)] <=> [$this->score($a, $words), $baku($b)]);

        return [array_map(fn (Place $p) => ['title' => $p->title, 'subtitle' => $p->subtitle, 'lat' => $p->lat, 'lng' => $p->lng, 'approximate' => $p->approximate], array_slice($places, 0, $limit)), $complete];
    }

    /** @return list<array<string, mixed>>|null */
    private function fetch(string $query, int $limit): ?array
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

        $features = $response->successful() ? $response->json('features') : null;

        // An error page (e.g. the public server's rate limit) must not be cached as "nothing found".
        if (! is_array($features)) {
            Log::warning('Photon answered '.$response->status().' without results');

            return null;
        }

        return $features;
    }

    private function place(array $p, array $coordinates, ?string $number): ?Place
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

        // A street without the typed house number: keep the number (the point is somewhere on the street).
        // Not on names that end in their own number ("… keçid 1", "28 May" contains the typed one).
        $approximate = false;
        if ($number !== null && ($p['osm_key'] ?? null) === 'highway' && ! isset($p['housenumber'])
            && ! preg_match('/\d\s*$/u', $title) && ! preg_match('/(^|\s)'.preg_quote($number, '/').'(\s|$)/u', $title)) {
            $title .= ' '.$number;
            $approximate = true;
        }

        $city = $p['city'] ?? $p['county'] ?? $p['state'] ?? null;
        $parts = array_filter([$name !== null && $street !== '' ? $street : null, $p['district'] ?? null, $city === null ? null : (self::CITY_NAMES[$city] ?? $city)]);
        $subtitle = implode(', ', array_unique($parts));

        return new Place(mb_substr($title, 0, 200), $subtitle === '' ? null : mb_substr($subtitle, 0, 250), (float) $coordinates[1], (float) $coordinates[0], $approximate);
    }

    /** "Səttar Bəhlulzadə 59" → "59"; the first number token, e.g. 15a. */
    private function houseNumber(string $query): ?string
    {
        return preg_match('/(?:^|\s)(\d{1,4}[a-zA-Z]?)(?:\s|$)/u', $query, $m) ? $m[1] : null;
    }

    /** @return list<string> lowercase words without Azerbaijani letters */
    private function words(string $text): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', strtr(mb_strtolower($text), self::FOLD), -1, PREG_SPLIT_NO_EMPTY);
    }

    /** Per typed word: 3 = a word of the title, 2 = the start of one, 1 = found in the address line, 0 = missing. */
    private function score(Place $place, array $typed): int
    {
        $title = $this->words($place->title);
        $rest = $this->words((string) $place->subtitle);
        $starts = fn (array $words, string $t) => array_filter($words, fn (string $w) => str_starts_with($w, $t)) !== [];

        return array_sum(array_map(fn (string $t) => match (true) {
            in_array($t, $title, true) => 3,
            $starts($title, $t) => 2,
            $starts($rest, $t) => 1,
            default => 0,
        }, $typed));
    }
}
