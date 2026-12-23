<?php

namespace Tests\Feature\Pricing;

use App\Modules\Access\Models\User;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use App\Modules\Pricing\Livewire\PricingZoneEdit;
use App\Modules\Pricing\Livewire\PricingZones;
use App\Modules\Pricing\Models\PricingZone;
use App\Modules\Pricing\Models\ZoneVehicleTariff;
use App\Modules\Pricing\Services\PricingRules;
use App\Modules\Pricing\Services\ZoneArea;
use App\Shared\Maps\Place;
use App\Shared\Maps\PlaceToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

/** Price zones: drawn on the admin map, one tariff per vehicle, and the quote priced by the zone of the stops. */
class PricingZonesTest extends TestCase
{
    use RefreshDatabase;

    private const FOUNTAIN = ['lat' => 40.371400, 'lng' => 49.837200];

    private const HEYDAR_ALIYEV_CENTER = ['lat' => 40.395600, 'lng' => 49.867800];

    private const SUMGAIT = ['lat' => 40.597800, 'lng' => 49.666700];

    private const GANJA = ['lat' => 40.682800, 'lng' => 46.360600];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
        $this->withHeader('Accept-Language', 'az');
    }

    /** Polygon GeoJSON of a lng/lat box (ring left open on purpose: ZoneArea closes it). */
    private function box(float $west, float $south, float $east, float $north): string
    {
        return json_encode(['type' => 'FeatureCollection', 'features' => [[
            'type' => 'Feature', 'properties' => [],
            'geometry' => ['type' => 'Polygon', 'coordinates' => [[[$west, $south], [$east, $south], [$east, $north], [$west, $north]]]],
        ]]]);
    }

    private function zone(string $name, int $level, string $geojson, array $tariffs, bool $status = true): PricingZone
    {
        $zone = PricingZone::create(['name' => $name, 'level' => $level, 'status' => $status]);
        $areas = app(ZoneArea::class);
        $areas->save($zone, $areas->parse($geojson));

        foreach ($tariffs as $vehicle => [$base, $includedKm, $perKm]) {
            $zone->tariffs()->create([
                'vehicle' => $vehicle, 'base' => $base, 'included_km' => $includedKm, 'per_km' => $perKm,
                'per_stop' => 1, 'per_wait_min' => 0.1, 'per_kg' => 0.2, 'free_kg' => 5, 'max_kg' => 200,
            ]);
        }

        return $zone;
    }

    private function baku(): PricingZone
    {
        return $this->zone('Bakı', 1, $this->box(49.70, 40.30, 50.10, 40.50), ['car' => [5, 3, 1], 'moto' => [4, 3, 0.7]]);
    }

    private function sumgait(): PricingZone
    {
        return $this->zone('Sumqayıt', 2, $this->box(49.55, 40.55, 49.75, 40.65), ['car' => [9, 10, 0.5]]);
    }

    private function stop(string $title, array $at): array
    {
        $place = new Place($title, 'Azərbaycan', $at['lat'], $at['lng']);

        return ['address' => $place->label(), 'place_id' => PlaceToken::issue($place)];
    }

    private function postQuote(string $vehicle, array ...$stops)
    {
        return $this->postJson('/api/v1/quote', ['vehicle' => $vehicle, 'mode' => 'fast', 'weight' => 1, 'stops' => $stops]);
    }

    private function km(array $a, array $b): float
    {
        $metres = (float) DB::selectOne(
            'select ST_Distance(ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) as m',
            [$a['lng'], $a['lat'], $b['lng'], $b['lat']],
        )->m;

        return round($metres / 1000 * app(PricingRules::class)->roadFactor(), 1);
    }

    public function test_a_route_inside_one_zone_uses_that_zones_tariff_with_the_included_km(): void
    {
        $this->baku();
        $km = $this->km(self::FOUNTAIN, self::HEYDAR_ALIYEV_CENTER);
        $billable = max(0, $km - 3);

        $quote = $this->postQuote('car', $this->stop('Fəvvarələr meydanı', self::FOUNTAIN), $this->stop('Heydər Əliyev Mərkəzi', self::HEYDAR_ALIYEV_CENTER))
            ->assertOk()->json('data');

        $this->assertSame('Bakı', $quote['zone']['name']);
        $this->assertEquals($km, $quote['distance_km']);
        $this->assertSame('5.00', $quote['lines'][0]['amount']);
        $this->assertSame('distance', $quote['lines'][1]['code']);
        $this->assertStringContainsString('ilk 3 km başlanğıc tarifə daxildir', $quote['lines'][1]['label']);
        $this->assertSame(number_format(5 + round($billable * 1, 2), 2, '.', ''), $quote['total']);
    }

    public function test_a_route_between_zones_is_priced_by_the_more_expensive_one_whatever_its_level(): void
    {
        $far = $this->box(49.55, 40.55, 49.75, 40.65);
        $near = $this->box(49.70, 40.30, 50.10, 40.50);
        $km = $this->km(self::FOUNTAIN, self::SUMGAIT);
        $from = $this->stop('Fəvvarələr meydanı', self::FOUNTAIN);
        $to = $this->stop('Sumqayıt', self::SUMGAIT);

        // The dearer zone has the lower level.
        $this->zone('Ucuz', 9, $near, ['car' => [3, 0, 0.5], 'moto' => [6, 0, 1]]);
        $this->zone('Baha', 1, $far, ['car' => [5, 0, 0.8], 'moto' => [2, 0, 1]]);

        foreach ([[$from, $to], [$to, $from]] as $stops) {
            $quote = $this->postQuote('car', ...$stops)->assertOk()->json('data');
            $this->assertSame('Baha', $quote['zone']['name']);
            $this->assertSame(number_format(5 + round($km * 0.8, 2), 2, '.', ''), $quote['total']);
        }

        // Compared per vehicle: for a moto the other zone is dearer.
        $this->assertSame('Ucuz', $this->postQuote('moto', $from, $to)->assertOk()->json('data.zone.name'));
    }

    public function test_the_whole_route_is_compared_not_only_the_base_and_a_tie_goes_to_the_higher_level(): void
    {
        $from = $this->stop('Fəvvarələr meydanı', self::FOUNTAIN);
        $to = $this->stop('Sumqayıt', self::SUMGAIT);
        // Over this distance (more than 25 km) the higher rate outweighs the higher base.
        $this->zone('Yüksək başlanğıc', 2, $this->box(49.70, 40.30, 50.10, 40.50), ['car' => [9, 10, 0.1], 'moto' => [4, 0, 1]]);
        $this->zone('Yüksək km', 1, $this->box(49.55, 40.55, 49.75, 40.65), ['car' => [5, 0, 1], 'moto' => [4, 0, 1]]);

        $this->assertSame('Yüksək km', $this->postQuote('car', $from, $to)->assertOk()->json('data.zone.name'));
        $this->assertSame('Yüksək başlanğıc', $this->postQuote('moto', $from, $to)->assertOk()->json('data.zone.name'));
    }

    public function test_a_vehicle_must_be_offered_in_every_zone_of_the_route(): void
    {
        $this->baku();
        $this->sumgait(); // no moto

        $this->postQuote('moto', $this->stop('Fəvvarələr meydanı', self::FOUNTAIN), $this->stop('Sumqayıt', self::SUMGAIT))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vehicle' => 'Moto bu zonada (Sumqayıt) mövcud deyil.']);
    }

    public function test_a_stop_outside_every_zone_is_not_served(): void
    {
        $this->baku();

        $this->postQuote('car', $this->stop('Fəvvarələr meydanı', self::FOUNTAIN), $this->stop('Gəncə', self::GANJA))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stops.1.address' => 'Bu ünvana hələ çatdırılma xidməti göstərilmir.']);
    }

    public function test_a_vehicle_switched_off_in_the_zone_is_not_offered(): void
    {
        $this->baku();

        $this->postQuote('truck', $this->stop('Fəvvarələr meydanı', self::FOUNTAIN), $this->stop('Heydər Əliyev Mərkəzi', self::HEYDAR_ALIYEV_CENTER))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vehicle' => 'Yük maşını bu zonada (Bakı) mövcud deyil.']);
    }

    public function test_an_address_that_cannot_be_located_is_refused_once_zones_exist(): void
    {
        $this->baku();

        $this->postQuote('car', ['address' => 'Nizami küç. 203'], $this->stop('Heydər Əliyev Mərkəzi', self::HEYDAR_ALIYEV_CENTER))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stops.0.address');
    }

    public function test_inactive_zones_are_ignored_and_without_zones_the_vehicle_tariffs_apply(): void
    {
        $this->zone('Bakı', 1, $this->box(49.70, 40.30, 50.10, 40.50), ['car' => [5, 3, 1]], status: false);

        $quote = $this->postQuote('car', $this->stop('Fəvvarələr meydanı', self::FOUNTAIN), $this->stop('Heydər Əliyev Mərkəzi', self::HEYDAR_ALIYEV_CENTER))
            ->assertOk()->json('data');

        $this->assertNull($quote['zone']);
        $this->assertSame('3.00', $quote['lines'][0]['amount']); // seeded car base
    }

    public function test_zone_area_accepts_drawn_and_pasted_geojson(): void
    {
        $areas = app(ZoneArea::class);

        $this->assertNull($areas->parse(''));
        $this->assertNull($areas->parse('{"type":"FeatureCollection","features":[]}'));
        $this->assertCount(1, $areas->parse($this->box(1, 1, 2, 2)));
        $this->assertSame([1.0, 1.0], $areas->parse($this->box(1, 1, 2, 2))[0][0][4]); // ring closed

        $multi = $areas->parse(json_encode(['type' => 'MultiPolygon', 'coordinates' => [
            [[[0, 0], [1, 0], [1, 1], [0, 0]]], [[[5, 5], [6, 5], [6, 6], [5, 5]]],
        ]]));
        $this->assertCount(2, $multi);

        foreach (['not json', '{"type":"Polygon","coordinates":[[[0,0],[1,1]]]}', '{"type":"Polygon","coordinates":[[[0,0],[500,0],[1,1]]]}'] as $bad) {
            try {
                $areas->parse($bad);
                $this->fail("Accepted: {$bad}");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_pages_need_the_pricing_permission(): void
    {
        $zone = PricingZone::create(['name' => 'Bakı']);

        foreach (['/admin/pricing-zones', "/admin/pricing-zones/{$zone->id}"] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }

        $this->actingAs(User::factory()->withPermissions(['hub_read'])->create());
        $this->get('/admin/pricing-zones')->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['pricing_read'])->create());
        $this->get('/admin/pricing-zones')->assertOk()->assertSee('Bakı');
        $this->get("/admin/pricing-zones/{$zone->id}")->assertOk()->assertDontSee('Nöqtələrlə çək');

        Livewire::test(PricingZones::class)->call('create')->assertForbidden();
    }

    public function test_staff_create_draw_and_price_a_zone(): void
    {
        $this->actingAs(User::factory()->withPermissions(['pricing_read', 'pricing_update'])->create());

        Livewire::test(PricingZones::class)
            ->call('create')
            ->set('name', 'Bakı mərkəz')
            ->set('color', '#ff0000')
            ->call('store')
            ->assertHasNoErrors()
            ->assertRedirect();

        $zone = PricingZone::where('name', 'Bakı mərkəz')->firstOrFail();
        $this->assertSame('#FF0000', $zone->color);

        $page = Livewire::test(PricingZoneEdit::class, ['zone' => $zone])
            ->assertSee('Nöqtələrlə çək')
            ->assertSet('rows.car.enabled', false)
            ->assertSet('rows.car.base', '3.00') // prefilled from the general tariff
            ->call('save')
            ->assertHasErrors('area'); // an active zone needs an area

        $page->set('area', $this->box(49.70, 40.30, 50.10, 40.50))
            ->call('save')
            ->assertHasErrors('rows'); // and at least one vehicle

        $page->set('rows.car.enabled', true)
            ->set('rows.car.included_km', '3')
            ->set('rows.car.max_kg', '1')
            ->call('save')
            ->assertHasErrors(['rows.car.max_kg' => 'gte'])
            ->set('rows.car.max_kg', '150')
            ->set('rows.car.per_stop', '') // optional: saved as 0
            ->set('rows.moto.base', 'abc') // switched off: not validated, not saved
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('zone-area-saved');

        $car = ZoneVehicleTariff::where('pricing_zone_id', $zone->id)->where('vehicle', 'car')->firstOrFail();
        $this->assertSame('3.00', $car->included_km);
        $this->assertSame('0.00', $car->per_stop);
        $this->assertTrue($car->status);
        $this->assertSame(1, $zone->tariffs()->count());
        $this->assertNotNull(PricingZone::query()->withGeoJson()->whereKey($zone->id)->value('geojson'));

        // Switching the car off keeps its prices for later.
        $page->set('rows.car.enabled', false)->set('rows.moto.enabled', true)->set('rows.moto.base', '4')->call('save')->assertHasNoErrors();
        $this->assertFalse($car->fresh()->status);
        $this->assertTrue($zone->tariffs()->where('vehicle', 'moto')->value('status'));

        $page->set('area', '{"type":"Polygon","coordinates":"x"}')->call('save')->assertHasErrors('area');
    }

    public function test_read_only_staff_cannot_save(): void
    {
        $this->actingAs(User::factory()->withPermissions(['pricing_read'])->create());
        $zone = PricingZone::create(['name' => 'Bakı']);

        Livewire::test(PricingZoneEdit::class, ['zone' => $zone])->call('save')->assertForbidden();
    }
}
