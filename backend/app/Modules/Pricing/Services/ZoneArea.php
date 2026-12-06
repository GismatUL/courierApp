<?php

namespace App\Modules\Pricing\Services;

use App\Modules\Pricing\Models\PricingZone;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Reads and writes the map area of a price zone. The admin map sends GeoJSON (a FeatureCollection of the drawn
 * shapes, or pasted GeoJSON such as OpenStreetMap district borders); it is stored as one valid MultiPolygon.
 */
class ZoneArea
{
    public const MAX_VERTICES = 50000;

    /**
     * GeoJSON text → MultiPolygon coordinates, or null when nothing is drawn.
     *
     * @return list<list<list<array{0: float, 1: float}>>>|null
     *
     * @throws InvalidArgumentException with a message for staff
     */
    public function parse(?string $json): ?array
    {
        if ($json === null || trim($json) === '') {
            return null;
        }

        $data = json_decode($json, true);

        if (! is_array($data)) {
            throw new InvalidArgumentException('Xəritə sahəsi düzgün GeoJSON deyil.');
        }

        $polygons = $this->polygons($data);
        $vertices = 0;

        foreach ($polygons as $p => $rings) {
            foreach ($rings as $r => $ring) {
                if (! is_array($ring) || count($ring) < 3) {
                    throw new InvalidArgumentException('Hər sahədə ən azı 3 nöqtə olmalıdır.');
                }

                $clean = [];

                foreach ($ring as $position) {
                    if (! is_array($position) || ! isset($position[0], $position[1]) || ! is_numeric($position[0]) || ! is_numeric($position[1])) {
                        throw new InvalidArgumentException('Xəritə sahəsində yanlış koordinat var.');
                    }

                    [$lng, $lat] = [(float) $position[0], (float) $position[1]];

                    if ($lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
                        throw new InvalidArgumentException('Koordinatlar uzunluq/en dairəsi hüdudlarından kənardadır.');
                    }

                    $clean[] = [$lng, $lat];
                }

                if ($clean[0] !== end($clean)) {
                    $clean[] = $clean[0]; // close the ring
                }

                if (count($clean) < 4) {
                    throw new InvalidArgumentException('Hər sahədə ən azı 3 nöqtə olmalıdır.');
                }

                $vertices += count($clean);
                $polygons[$p][$r] = $clean;
            }
        }

        if ($polygons === []) {
            return null;
        }

        if ($vertices > self::MAX_VERTICES) {
            throw new InvalidArgumentException('Sahə çox mürəkkəbdir (maks. '.self::MAX_VERTICES.' nöqtə). Sərhədi sadələşdirin.');
        }

        return $polygons;
    }

    /** Stores the area (null clears it). Self-intersections from hand drawing are repaired with ST_MakeValid. */
    public function save(PricingZone $zone, ?array $multiPolygon): void
    {
        if ($multiPolygon === null) {
            DB::update('update pricing_zones set area = null where id = ?', [$zone->id]);

            return;
        }

        $geojson = json_encode(['type' => 'MultiPolygon', 'coordinates' => $multiPolygon], JSON_THROW_ON_ERROR);

        DB::update(
            'update pricing_zones set area = ST_Multi(ST_CollectionExtract(ST_MakeValid(ST_SetSRID(ST_GeomFromGeoJSON(?), 4326)), 3))::geography where id = ?',
            [$geojson, $zone->id],
        );

        if (DB::table('pricing_zones')->where('id', $zone->id)->whereRaw('area is null or ST_IsEmpty(area::geometry)')->exists()) {
            DB::update('update pricing_zones set area = null where id = ?', [$zone->id]);

            throw new InvalidArgumentException('Çəkilmiş sahənin sahəsi sıfırdır. Zonanı yenidən çəkin.');
        }
    }

    /** @return list<mixed> polygons as raw coordinate arrays */
    private function polygons(array $data): array
    {
        return match ($data['type'] ?? null) {
            'FeatureCollection' => array_merge(...array_map(fn ($f) => is_array($f) ? $this->polygons($f) : [], $this->list($data['features'] ?? null))),
            'Feature' => is_array($data['geometry'] ?? null) ? $this->polygons($data['geometry']) : [],
            'GeometryCollection' => array_merge(...array_map(fn ($g) => is_array($g) ? $this->polygons($g) : [], $this->list($data['geometries'] ?? null))),
            'Polygon' => [$this->array($data['coordinates'] ?? null)],
            'MultiPolygon' => array_values($this->array($data['coordinates'] ?? null)),
            // Points and lines drawn by mistake are ignored; anything else is not GeoJSON.
            'Point', 'MultiPoint', 'LineString', 'MultiLineString' => [],
            default => throw new InvalidArgumentException('Xəritə sahəsi düzgün GeoJSON deyil.'),
        };
    }

    private function list(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [];
    }

    private function array(mixed $value): array
    {
        if (! is_array($value) || $value === []) {
            throw new InvalidArgumentException('Xəritə sahəsi düzgün GeoJSON deyil.');
        }

        return array_values($value);
    }
}
