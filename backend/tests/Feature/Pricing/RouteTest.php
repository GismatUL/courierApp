<?php

namespace Tests\Feature\Pricing;

use App\Shared\Maps\Place;
use App\Shared\Maps\PlaceToken;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** POST /api/v1/route: the stops' coordinates and the road between them (OSRM, faked). */
class RouteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.maps.osrm_url' => 'http://osrm.test']);
    }

    private function stop(string $title, float $lat, float $lng): array
    {
        $place = new Place($title, null, $lat, $lng);

        return ['address' => $place->label(), 'place_id' => PlaceToken::issue($place)];
    }

    private function stops(): array
    {
        return [$this->stop('Ağ Şəhər', 40.384838, 49.879859), $this->stop('28 May', 40.37913, 49.856555)];
    }

    public function test_it_returns_the_stops_and_the_road_between_them_and_caches_the_road(): void
    {
        Http::fake(['osrm.test/*' => Http::response(['code' => 'Ok', 'routes' => [['geometry' => ['coordinates' => [[49.87986, 40.38484], [49.87, 40.38], [49.85656, 40.37913]]]]]])]);

        foreach ([1, 2] as $_) {
            $this->postJson('/api/v1/route', ['stops' => $this->stops()])->assertOk()->assertExactJson(['data' => [
                'stops' => [['lat' => 40.384838, 'lng' => 49.879859], ['lat' => 40.37913, 'lng' => 49.856555]],
                'path' => [[40.38484, 49.87986], [40.38, 49.87], [40.37913, 49.85656]],
            ]]);
        }

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'http://osrm.test/route/v1/driving/49.87986,40.38484;49.85656,40.37913?'));
    }

    public function test_the_stops_are_still_returned_when_routing_fails_or_is_not_set_up(): void
    {
        Http::fake(['osrm.test/*' => Http::response(['code' => 'NoRoute'], 400)]);
        $this->postJson('/api/v1/route', ['stops' => $this->stops()])->assertOk()->assertJsonPath('data.path', null)->assertJsonPath('data.stops.0.lat', 40.384838);

        config(['services.maps.osrm_url' => '']);
        $this->postJson('/api/v1/route', ['stops' => $this->stops()])->assertOk()->assertJsonPath('data.path', null);
        Http::assertSentCount(1);
    }

    public function test_an_unknown_address_has_no_point_and_no_road_is_asked_for(): void
    {
        Http::fake();
        $this->postJson('/api/v1/route', ['stops' => [$this->stops()[0], ['address' => 'Naməlum yer']]])
            ->assertOk()->assertJsonPath('data.stops.1', null)->assertJsonPath('data.path', null);
        Http::assertNothingSent();
    }

    public function test_one_stop_is_enough_and_none_is_refused(): void
    {
        $this->postJson('/api/v1/route', ['stops' => [$this->stops()[0]]])->assertOk()->assertJsonCount(1, 'data.stops');
        $this->postJson('/api/v1/route', ['stops' => []])->assertUnprocessable();
    }
}
