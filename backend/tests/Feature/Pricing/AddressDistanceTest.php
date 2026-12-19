<?php

namespace Tests\Feature\Pricing;

use App\Modules\Access\Models\User;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Orders\Models\OrderStop;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use App\Modules\Pricing\Services\PlaceholderDistance;
use App\Modules\Pricing\Services\PricingRules;
use App\Shared\Maps\Place;
use App\Shared\Maps\PlaceToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Address suggestions (Photon, faked) and PostGIS distances: straight line × the road factor. */
class AddressDistanceTest extends TestCase
{
    use RefreshDatabase;

    private const FOUNTAIN = ['lat' => 40.371400, 'lng' => 49.837200];

    private const HEYDAR_ALIYEV_CENTER = ['lat' => 40.395600, 'lng' => 49.867800];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
        config(['services.maps.provider' => 'photon', 'services.maps.photon_url' => 'https://photon.test']);
        // Serialize like the file/redis stores do (serializable_classes = false: no objects come back).
        config(['cache.stores.array.serialize' => true]);
        Cache::forgetDriver('array');
        $this->withHeaders(['Origin' => 'http://localhost:3000', 'Accept-Language' => 'az']);
    }

    private function feature(array $properties, float $lng, float $lat): array
    {
        return ['type' => 'Feature', 'properties' => [...$properties], 'geometry' => ['type' => 'Point', 'coordinates' => [$lng, $lat]]];
    }

    private function fakePhoton(array $features): void
    {
        Http::fake(['photon.test/*' => Http::response(['type' => 'FeatureCollection', 'features' => $features])]);
    }

    private function stop(string $title, ?string $subtitle, array $at): array
    {
        $place = new Place($title, $subtitle, $at['lat'], $at['lng']);

        return ['address' => $place->label(), 'place_id' => PlaceToken::issue($place)];
    }

    /** Geodesic distance in km between the two test points, as PostGIS measures it. */
    private function straightKm(): float
    {
        return (float) DB::selectOne(
            'select ST_Distance(ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) / 1000 as km',
            [self::FOUNTAIN['lng'], self::FOUNTAIN['lat'], self::HEYDAR_ALIYEV_CENTER['lng'], self::HEYDAR_ALIYEV_CENTER['lat']],
        )->km;
    }

    private function quote(array $stops): array
    {
        return $this->postJson('/api/v1/quote', ['vehicle' => 'car', 'mode' => 'fast', 'weight' => 1, 'stops' => $stops])->assertOk()->json('data');
    }

    public function test_suggestions_are_real_addresses_in_azerbaijan_with_a_place_id(): void
    {
        $this->fakePhoton([
            $this->feature(['name' => '28 Mall', 'street' => 'Azadlıq prospekti', 'housenumber' => '15a', 'district' => 'Nəsimi rayonu', 'city' => 'Bakı', 'countrycode' => 'AZ', 'osm_value' => 'mall'], 49.8467, 40.3790),
            $this->feature(['name' => '28 Mall', 'street' => 'Füzuli küçəsi', 'city' => 'Bakı', 'countrycode' => 'AZ', 'osm_value' => 'bus_stop'], 49.8454, 40.3793),
            $this->feature(['street' => 'Nizami', 'housenumber' => '10', 'city' => 'Sumqayıt', 'countrycode' => 'AZ', 'osm_value' => 'yes'], 49.6667, 40.5978),
            $this->feature(['name' => 'Tbilisi Mall', 'city' => 'Tbilisi', 'countrycode' => 'GE'], 44.79, 41.72),
        ]);

        $data = $this->getJson('/api/v1/places?q=28%20mall')->assertOk()->json('data');

        $this->assertSame(['28 Mall, Azadlıq prospekti 15a, Nəsimi rayonu, Bakı', 'Nizami 10, Sumqayıt'], array_column($data, 'label'));
        $this->assertSame('Azadlıq prospekti 15a, Nəsimi rayonu, Bakı', $data[0]['subtitle']);
        $this->assertSame(['lat' => 40.379, 'lng' => 49.8467], PlaceToken::read($data[0]['id'], $data[0]['label']));
        Http::assertSent(fn (Request $r) => $r['q'] === '28 mall' && $r['bbox'] !== null);
    }

    public function test_short_queries_and_an_unreachable_provider_give_no_suggestions(): void
    {
        Http::fake(['photon.test/*' => Http::response('down', 503)]);

        $this->getJson('/api/v1/places?q=ni')->assertOk()->assertExactJson(['data' => []]);
        $this->getJson('/api/v1/places?q=nizami')->assertOk()->assertExactJson(['data' => []]);
        $this->getJson('/api/v1/places')->assertUnprocessable()->assertJsonValidationErrors('q');
        Http::assertSentCount(1);
    }

    public function test_e_typed_for_schwa_still_finds_the_street_and_keeps_the_house_number(): void
    {
        $street = $this->feature(['name' => 'Səttar Bəhlulzadə küçəsi', 'district' => 'Binəqədi rayonu', 'city' => 'Bakı', 'countrycode' => 'AZ', 'osm_key' => 'highway', 'osm_value' => 'residential'], 49.83, 40.42);
        $park = $this->feature(['name' => 'Bəhlulzadə parkı', 'city' => 'Bakı', 'countrycode' => 'AZ', 'osm_key' => 'leisure', 'osm_value' => 'park'], 49.95, 40.40);
        // Photon matches ü/ş/ı without their marks but not ə typed as e.
        Http::fake(fn (Request $r) => Http::response(['features' => str_contains($r['q'], 'ə') ? [$park, $street] : []]));

        $data = $this->getJson('/api/v1/places?q='.urlencode('settar behlulzade 59'))->assertOk()->json('data');

        // the street matches every typed word, so it comes first; the number stays on the street, not on the park
        $this->assertSame(['Səttar Bəhlulzadə küçəsi 59, Binəqədi rayonu, Bakı', 'Bəhlulzadə parkı, Bakı'], array_column($data, 'label'));
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r['q'] === 'səttar bəhlulzadə 59');
    }

    public function test_an_error_page_is_not_cached_as_nothing_found(): void
    {
        Http::fakeSequence('photon.test/*')
            ->push('<html>Too many requests</html>', 200, ['Content-Type' => 'text/html'])
            ->push(['features' => [$this->feature(['name' => '28 Mall', 'city' => 'Bakı', 'countrycode' => 'AZ'], 49.84, 40.37)]]);

        $this->getJson('/api/v1/places?q=28 mall')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/places?q=28 mall')->assertOk()->assertJsonPath('data.0.label', '28 Mall, Bakı');
    }

    public function test_suggestions_are_cached(): void
    {
        $this->fakePhoton([$this->feature(['street' => 'Nizami', 'housenumber' => '10', 'city' => 'Bakı', 'countrycode' => 'AZ'], 49.83, 40.37)]);

        $this->getJson('/api/v1/places?q=Nizami 10')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/places?q=nizami  10')->assertOk()->assertJsonCount(1, 'data');
        Http::assertSentCount(1);
    }

    public function test_chosen_suggestions_are_priced_by_postgis_straight_line_times_the_road_factor(): void
    {
        Http::fake();
        $stops = [$this->stop('Fəvvarələr meydanı', 'Bakı', self::FOUNTAIN), $this->stop('Heydər Əliyev Mərkəzi', 'Bakı', self::HEYDAR_ALIYEV_CENTER)];

        $straight = $this->straightKm();
        $this->assertEqualsWithDelta(3.8, $straight, 0.3);

        $quote = $this->quote($stops);
        $this->assertEquals(round($straight * 1.3, 1), $quote['distance_km']);
        $this->assertSame('Məsafə · '.number_format(round($straight * 1.3, 1), 1, ',', ' ').' km × 0,80 ₼', $quote['lines'][1]['label']);

        app(PricingRules::class)->save(['pricing_road_factor' => '1.5']);
        $this->assertEquals(round($straight * 1.5, 1), $this->quote($stops)['distance_km']);

        // Known coordinates come from the token, so the maps provider is not asked.
        Http::assertNothingSent();
    }

    public function test_a_place_id_only_counts_for_the_address_it_was_issued_with(): void
    {
        $stops = [$this->stop('Fəvvarələr meydanı', 'Bakı', self::FOUNTAIN), $this->stop('Heydər Əliyev Mərkəzi', 'Bakı', self::HEYDAR_ALIYEV_CENTER)];
        $stops[1]['address'] = 'Mərdəkan, bağ evi';            // text changed after choosing
        $forged = [$stops[0], ['address' => 'Heydər Əliyev Mərkəzi, Bakı', 'place_id' => '40.371500,49.837300.'.str_repeat('a', 64)]];

        config(['services.maps.provider' => 'none']);

        $this->assertEquals(PlaceholderDistance::leg($stops[0]['address'], 'Mərdəkan, bağ evi'), $this->quote($stops)['distance_km']);
        $this->assertEquals(PlaceholderDistance::leg($stops[0]['address'], 'Heydər Əliyev Mərkəzi, Bakı'), $this->quote($forged)['distance_km']);
    }

    public function test_typed_addresses_are_located_by_the_provider(): void
    {
        $this->fakePhoton([$this->feature(['name' => 'Heydər Əliyev Mərkəzi', 'city' => 'Bakı', 'countrycode' => 'AZ'], self::HEYDAR_ALIYEV_CENTER['lng'], self::HEYDAR_ALIYEV_CENTER['lat'])]);

        $quote = $this->quote([$this->stop('Fəvvarələr meydanı', 'Bakı', self::FOUNTAIN), ['address' => 'Heydər Əliyev Mərkəzi']]);

        $this->assertEquals(round($this->straightKm() * 1.3, 1), $quote['distance_km']);
    }

    public function test_the_order_keeps_the_coordinates_it_was_priced_from(): void
    {
        Http::fake(['photon.test/*' => Http::response(['features' => []])]);
        $this->actingAs(ClientAccount::create(['phone' => '+994501234567', 'name' => 'Rəşad']), 'client');
        $pickup = $this->stop('Fəvvarələr meydanı', 'Bakı', self::FOUNTAIN);

        $this->postJson('/api/v1/orders', [
            'vehicle' => 'car', 'mode' => 'fast', 'weight' => 1, 'payment_method' => 'cash',
            'stops' => [
                [...$pickup, 'contact_phone' => '0501234567'],
                ['address' => 'Naməlum küçə 1', 'contact_phone' => '0557654321'],
            ],
        ])->assertCreated()->assertJsonMissingPath('data.stops.0.location');

        $located = OrderStop::query()->orderBy('position')
            ->selectRaw('ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng')->get()
            ->map(fn ($s) => $s->lat === null ? null : [round($s->lat, 6), round($s->lng, 6)])->all();

        $this->assertSame([[self::FOUNTAIN['lat'], self::FOUNTAIN['lng']], null], $located);

        // staff see the priced point on the order page, and which stop has none
        $this->actingAs(User::factory()->withPermissions(['website_order_read'])->create());
        $this->get('/admin/website-orders/'.OrderStop::query()->value('order_id'))->assertOk()
            ->assertSee('mlat=40.3714&mlon=49.8372', false)
            ->assertSee('Koordinat yoxdur');
    }

    public function test_a_failed_schwa_variant_is_not_cached_as_nothing_found(): void
    {
        $street = $this->feature(['name' => 'Səttar Bəhlulzadə küçəsi', 'city' => 'Bakı', 'countrycode' => 'AZ', 'osm_key' => 'highway'], 49.83, 40.42);
        // first visit: the plain query finds nothing and the ə-variant is rate-limited
        Http::fakeSequence('photon.test/*')
            ->push(['features' => []])
            ->push('Too many requests', 503)
            ->push(['features' => []])
            ->push(['features' => [$street]]);

        $this->getJson('/api/v1/places?q='.urlencode('settar behlulzade 59'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/places?q='.urlencode('settar behlulzade 59'))->assertOk()
            ->assertJsonPath('data.0.label', 'Səttar Bəhlulzadə küçəsi 59, Bakı');
        Http::assertSentCount(4);
    }

    public function test_a_house_number_missing_from_the_map_is_marked_approximate(): void
    {
        $this->fakePhoton([
            $this->feature(['name' => 'Abay Kunanbayev küçəsi', 'district' => 'Binəqədi rayonu', 'city' => 'Baku', 'countrycode' => 'AZ', 'osm_key' => 'highway'], 49.85, 40.43),
            $this->feature(['street' => 'Atatürk prospekti', 'housenumber' => '112', 'city' => 'Баку', 'countrycode' => 'AZ', 'osm_key' => 'building'], 49.87, 40.40),
        ]);

        $data = $this->getJson('/api/v1/places?q='.urlencode('Abay Kunanbayev 112'))->assertOk()->json('data');
        $byTitle = array_column($data, null, 'title');

        $this->assertTrue($byTitle['Abay Kunanbayev küçəsi 112']['approximate']);
        $this->assertFalse($byTitle['Atatürk prospekti 112']['approximate']);
        // OpenStreetMap's "Baku" / "Баку" are shown in Azerbaijani
        $this->assertSame('Binəqədi rayonu, Bakı', $byTitle['Abay Kunanbayev küçəsi 112']['subtitle']);
        $this->assertSame('Bakı', $byTitle['Atatürk prospekti 112']['subtitle']);
    }

    public function test_a_pin_keeps_the_typed_address_and_prices_from_the_pin(): void
    {
        Http::fake();

        $pin = $this->getJson('/api/v1/places/pin?'.http_build_query(['lat' => self::HEYDAR_ALIYEV_CENTER['lat'], 'lng' => self::HEYDAR_ALIYEV_CENTER['lng'], 'label' => 'Abay Kunanbayev küçəsi 112, mənzil 5']))
            ->assertOk()->json('data');

        $this->assertSame('Abay Kunanbayev küçəsi 112, mənzil 5', $pin['label']);
        $this->assertFalse($pin['approximate']);
        $this->assertSame(self::HEYDAR_ALIYEV_CENTER, PlaceToken::read($pin['id'], $pin['label']));

        $quote = $this->quote([$this->stop('Fəvvarələr meydanı', 'Bakı', self::FOUNTAIN), ['address' => $pin['label'], 'place_id' => $pin['id']]]);
        $this->assertEquals(round($this->straightKm() * 1.3, 1), $quote['distance_km']);
        // the label came from the visitor, so the maps provider was not asked
        Http::assertNothingSent();
    }

    public function test_a_pin_without_text_is_named_by_the_nearest_address(): void
    {
        Http::fakeSequence('photon.test/*')
            ->push(['features' => [$this->feature(['street' => 'Füzuli küçəsi', 'housenumber' => '49', 'district' => 'Nəsimi rayonu', 'city' => 'Baku', 'countrycode' => 'AZ', 'osm_key' => 'building'], 49.84, 40.38)]])
            ->push(['features' => []]);

        $this->getJson('/api/v1/places/pin?lat=40.380000&lng=49.840000')->assertOk()
            ->assertJsonPath('data.label', 'Füzuli küçəsi 49, Nəsimi rayonu, Bakı')
            ->assertJsonPath('data.lat', 40.38);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/reverse'));

        $this->getJson('/api/v1/places/pin?lat=40.5&lng=49.9')->assertOk()
            ->assertJsonPath('data.label', 'Xəritədə seçilmiş nöqtə (40.50000, 49.90000)');
    }

    public function test_a_pin_must_be_in_azerbaijan(): void
    {
        $this->getJson('/api/v1/places/pin?lat=41.72&lng=44.50')->assertUnprocessable()->assertJsonValidationErrors('lng');
        $this->getJson('/api/v1/places/pin?lat=55.75&lng=37.61')->assertUnprocessable()->assertJsonValidationErrors(['lat', 'lng']);
        $this->getJson('/api/v1/places/pin')->assertUnprocessable()->assertJsonValidationErrors(['lat', 'lng']);
    }
}
