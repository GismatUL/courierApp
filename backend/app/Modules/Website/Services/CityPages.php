<?php

namespace App\Modules\Website\Services;

use App\Modules\Website\Models\City;

/**
 * The facts of a city landing page (/cities/{slug}): delivery time, vehicles and nearby places.
 * Fields the admin leaves empty come from the region's service promise below.
 */
class CityPages
{
    /** [delivery time, note, vehicles] per kind of place. */
    private const DEFAULTS = [
        'baku' => ['30–60 dəqiqə', 'Şəhər daxilində sürətli çatdırılma: ən yaxın kuryer dərhal yola çıxır.', 'Piyada, moto, avtomobil və yük maşını'],
        'absheron' => ['1–2 saat', 'Bakı ilə arasında gün ərzində bir neçə dəfə, şəhər daxilində isə sürətli çatdırılma.', 'Moto, avtomobil və yük maşını'],
        'regions' => ['Həmin gün', 'Bakıdan və Bakıya şəhərlərarası çatdırılma həmin gün, uzaq rayonlara növbəti gün.', 'Avtomobil və yük maşını; şəhər daxilində moto'],
    ];

    /** @return array{name: string, slug: string, region: string, neighbours: list<string>, delivery_time: string, delivery_note: string, vehicles: string}|null */
    public function find(string $slug): ?array
    {
        $city = City::active()->where('slug', $slug)->first();
        if (! $city) {
            return null;
        }

        $kind = match (true) {
            $city->name === 'Bakı' => 'baku',
            $city->region === 'Abşeron-Xızı' => 'absheron',
            default => 'regions',
        };
        [$time, $note, $vehicles] = self::DEFAULTS[$kind];

        $sameRegion = City::active()->ordered()->where('region', $city->region)->whereKeyNot($city->id)->pluck('name')->all();
        $neighbours = match ($kind) {
            'baku' => City::active()->ordered()->where('region', 'Abşeron-Xızı')->limit(3)->pluck('name')->all(),
            'absheron' => ['Bakı', ...$sameRegion],
            default => $sameRegion,
        };

        return [
            'name' => $city->name,
            'slug' => $city->slug,
            'region' => $city->region,
            'neighbours' => array_values($neighbours),
            'delivery_time' => $city->delivery_time ?: $time,
            'delivery_note' => $city->delivery_note ?: $note,
            'vehicles' => $city->vehicles_note ?: $vehicles,
        ];
    }
}
