<?php

namespace Tests\Feature\Orders;

use App\Modules\Access\Database\Seeders\StaffSeeder;
use App\Modules\Access\Models\User;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Services\CourierService;
use App\Modules\Network\Models\Hub;
use App\Modules\Orders\Livewire\OrderShow;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderPlacement;
use App\Modules\Orders\Services\OrderTracking;
use App\Modules\Orders\Services\OrderWorkflow;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use App\Shared\Maps\Place;
use App\Shared\Maps\PlaceToken;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private ClientAccount $client;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PricingSeeder::class, StaffSeeder::class]);
        $this->client = ClientAccount::create(['phone' => '+994501234567', 'name' => 'Rəşad']);
        $this->staff = User::factory()->withPermissions(['website_order_read', 'website_order_dispatch'])->create();
        $this->withHeaders(['Origin' => 'http://localhost:3000', 'Accept-Language' => 'az']);
    }

    private function order(): Order
    {
        return app(OrderPlacement::class)->place($this->client, [
            'vehicle' => 'moto', 'mode' => 'fast', 'weight' => 2, 'payment_method' => 'cash',
            'stops' => [
                ['address' => 'Nizami küç. 203'],
                ['address' => 'Ağ Şəhər', 'contact_name' => 'Aysel', 'contact_phone' => '+994557654321', 'cash_amount' => 25, 'note' => 'Zəng edin'],
            ],
        ])[0];
    }

    private function courier(): Courier
    {
        $hub = Hub::firstOrCreate(['name' => 'Bakı'], ['address' => 'Nizami 1', 'latitude' => 40.4, 'longitude' => 49.8]);

        return app(CourierService::class)->save(
            null,
            ['name' => 'Nazim Əliyev', 'email' => 'nazim'.uniqid().'@kuryer.test', 'mobile' => '994501112233', 'password' => 'courier-pass-1', 'status' => true],
            ['hub_id' => $hub->id, 'type' => 'company', 'car_type' => 'motorbike', 'car_number' => '10-AB-123', 'min_delivery_parcel' => 0, 'opening_balance' => 0],
        );
    }

    private function onTheWay(): Order
    {
        $order = $this->order();
        $workflow = app(OrderWorkflow::class);
        $workflow->assign($order, $this->courier(), $this->staff);

        return $workflow->pickUp($order, $this->staff);
    }

    public function test_public_tracking_hides_personal_details(): void
    {
        $order = $this->onTheWay();

        $data = $this->getJson("/api/v1/track/{$order->tracking_id}")->assertOk()->json('data');

        $this->assertFalse($data['is_owner']);
        $this->assertSame('picked_up', $data['status']['code']);
        $this->assertSame(['done', 'done', 'current', 'upcoming'], array_column($data['steps'], 'state'));
        $this->assertSame('Ağ Şəhər', $data['stops'][1]['address']);
        $this->assertArrayNotHasKey('contact_phone', $data['stops'][1]);
        $this->assertArrayNotHasKey('cash_amount', $data['stops'][1]);
        $this->assertSame('Nazim', $data['courier']['name']);
        $this->assertNull($data['courier']['phone']);
        $this->assertNull($data['courier']['car_number']);
        $this->assertNull($data['total']);
        $this->assertIsInt($data['eta']['minutes']);

        $this->getJson('/api/v1/track/KNAAAAAAAA')->assertNotFound()->assertJsonPath('message', 'Tapılmadı.');
    }

    public function test_anyone_with_the_link_gets_the_route_for_the_map(): void
    {
        config(['services.maps.osrm_url' => 'http://osrm.test']);
        Http::fake(['osrm.test/*' => Http::response(['routes' => [['geometry' => ['coordinates' => [[49.82, 40.41], [49.85, 40.4], [49.88, 40.38]]]]]])]);
        $stop = function (string $title, float $lat, float $lng): array {
            $place = new Place($title, null, $lat, $lng);

            return ['address' => $place->label(), 'place_id' => PlaceToken::issue($place), 'contact_phone' => '+994557654321'];
        };
        [$order] = app(OrderPlacement::class)->place($this->client, [
            'vehicle' => 'moto', 'mode' => 'fast', 'weight' => 2, 'payment_method' => 'cash',
            'stops' => [$stop('Rəsulzadə', 40.41, 49.82), $stop('Ağ Şəhər', 40.38, 49.88)],
        ]);

        $this->getJson("/api/v1/track/{$order->tracking_id}/route")->assertOk()->assertExactJson(['data' => [
            'stops' => [['lat' => 40.41, 'lng' => 49.82], ['lat' => 40.38, 'lng' => 49.88]],
            'path' => [[40.41, 49.82], [40.4, 49.85], [40.38, 49.88]],
        ]]);
    }

    public function test_the_route_of_an_order_without_map_points_is_empty(): void
    {
        $order = $this->order();

        $this->getJson("/api/v1/track/{$order->tracking_id}/route")->assertOk()->assertExactJson(['data' => ['stops' => [null, null], 'path' => null]]);
        $this->getJson('/api/v1/track/KNAAAAAAAA/route')->assertNotFound();
    }

    public function test_owner_sees_contacts_courier_phone_and_price_but_another_client_does_not(): void
    {
        $order = $this->onTheWay();

        $data = $this->actingAs($this->client, 'client')->getJson("/api/v1/track/{$order->tracking_id}")->json('data');
        $this->assertTrue($data['is_owner']);
        $this->assertSame('+994557654321', $data['stops'][1]['contact_phone']);
        $this->assertSame('Nazim Əliyev', $data['courier']['name']);
        $this->assertSame('+994501112233', $data['courier']['phone']);
        $this->assertSame('10-AB-123', $data['courier']['car_number']);
        $this->assertSame($order->total, $data['total']);

        Auth::forgetGuards();
        $other = ClientAccount::create(['phone' => '+994507654321']);
        $data = $this->actingAs($other, 'client')->getJson("/api/v1/track/{$order->tracking_id}")->json('data');
        $this->assertFalse($data['is_owner']);
        $this->assertNull($data['courier']['phone']);
    }

    public function test_eta_follows_the_route_length(): void
    {
        $order = $this->onTheWay();
        $tracking = app(OrderTracking::class);
        $ride = (int) ceil((float) $order->distance_km * 3);

        $this->assertSame($ride, $tracking->eta($order, CarbonImmutable::parse($order->picked_up_at))['minutes']);
        $this->assertSame(1, $tracking->eta($order, CarbonImmutable::parse($order->picked_up_at)->addHours(5))['minutes']);
        $this->assertNull($tracking->eta($this->order()));
    }

    public function test_delivery_with_proof_photo_and_owner_rating(): void
    {
        Storage::fake('local');
        $order = $this->onTheWay();

        $this->actingAs($this->staff);
        Livewire::test(OrderShow::class, ['order' => $order])
            ->set('receivedBy', 'Aysel Məmmədova')
            ->set('proof', UploadedFile::fake()->image('door.jpg'))
            ->call('deliver')->assertHasNoErrors();

        $order->refresh();
        $this->assertSame('Aysel Məmmədova', $order->received_by);
        Storage::disk('local')->assertExists($order->proof_photo_path);
        $this->get("/admin/website-orders/{$order->id}/proof")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        // Public: delivered, but neither the name nor the photo.
        Auth::forgetGuards();
        $public = $this->getJson("/api/v1/track/{$order->tracking_id}")->json('data');
        $this->assertSame(['done', 'done', 'done', 'done'], array_column($public['steps'], 'state'));
        $this->assertNull($public['delivered']['received_by']);
        $this->assertFalse($public['delivered']['has_photo']);
        $this->assertFalse($public['can_rate']);

        $this->actingAs($this->client, 'client');
        $own = $this->getJson("/api/v1/track/{$order->tracking_id}")->json('data');
        $this->assertSame('Aysel Məmmədova', $own['delivered']['received_by']);
        $this->assertTrue($own['delivered']['has_photo']);
        $this->assertTrue($own['can_rate']);
        $this->get("/api/v1/orders/{$order->tracking_id}/proof")->assertOk();

        $this->postJson("/api/v1/orders/{$order->tracking_id}/rating", ['stars' => 6])->assertJsonValidationErrors('stars');
        $this->postJson("/api/v1/orders/{$order->tracking_id}/rating", ['stars' => 5, 'comment' => 'Çox sürətli'])
            ->assertCreated()->assertJsonPath('data.rating.stars', 5)->assertJsonPath('data.can_rate', false);
        $this->postJson("/api/v1/orders/{$order->tracking_id}/rating", ['stars' => 1])->assertJsonValidationErrors('stars');
        $this->assertEquals(5, $this->getJson("/api/v1/track/{$order->tracking_id}")->json('data.courier.rating'));
        $this->assertSame(1, $this->getJson("/api/v1/track/{$order->tracking_id}")->json('data.courier.deliveries'));

        // Another client: no photo, no rating.
        Auth::forgetGuards();
        $this->actingAs(ClientAccount::create(['phone' => '+994507654321']), 'client');
        $this->get("/api/v1/orders/{$order->tracking_id}/proof", ['Accept' => 'application/json'])->assertNotFound();
        $this->postJson("/api/v1/orders/{$order->tracking_id}/rating", ['stars' => 1])->assertNotFound();
    }

    public function test_only_delivered_orders_can_be_rated_and_bad_files_are_refused(): void
    {
        $order = $this->onTheWay();
        $this->actingAs($this->client, 'client')
            ->postJson("/api/v1/orders/{$order->tracking_id}/rating", ['stars' => 4])->assertJsonValidationErrors('stars');

        Auth::forgetGuards();
        $this->actingAs($this->staff);
        Livewire::test(OrderShow::class, ['order' => $order])
            ->set('proof', UploadedFile::fake()->create('proof.svg', 10, 'image/svg+xml'))
            ->call('deliver')->assertHasErrors('proof');
        $this->assertNull($order->fresh()->delivered_at);
    }

    public function test_cancelled_order_shows_the_cancelled_step(): void
    {
        $order = $this->order();
        $this->actingAs($this->client, 'client')->postJson("/api/v1/orders/{$order->tracking_id}/cancel")->assertOk();

        $steps = $this->getJson("/api/v1/track/{$order->tracking_id}")->json('data.steps');
        $this->assertSame(['searching', 'cancelled'], array_column($steps, 'code'));
    }
}
