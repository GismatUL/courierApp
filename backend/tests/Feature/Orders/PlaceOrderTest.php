<?php

namespace Tests\Feature\Orders;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Orders\Events\OrderStatusChanged;
use App\Modules\Orders\Models\Order;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use App\Modules\Pricing\Models\PromoCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    private ClientAccount $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
        $this->client = ClientAccount::create(['phone' => '+994501234567', 'name' => 'Rəşad']);
        $this->withHeaders(['Origin' => 'http://localhost:3000', 'Accept-Language' => 'az']);
    }

    private function body(array $overrides = []): array
    {
        return [
            'vehicle' => 'car', 'mode' => 'fast', 'weight' => 3, 'contents' => 'Sənədlər', 'declared_value' => 50,
            'payment_method' => 'cash',
            'extras' => ['door_to_door' => true, 'sms' => true],
            'stops' => [
                ['address' => 'Nizami küç. 203', 'contact_name' => 'Rəşad', 'contact_phone' => '050 123 45 67', 'cash_amount' => 0],
                ['address' => 'Ağ Şəhər', 'contact_name' => 'Aysel', 'contact_phone' => '+994 55 765 43 21', 'entrance' => '2-ci giriş', 'note' => 'Zəng edin', 'cash_amount' => 25],
            ],
            ...$overrides,
        ];
    }

    public function test_guests_cannot_place_orders(): void
    {
        $this->postJson('/api/v1/orders', $this->body())->assertUnauthorized();
        $this->assertSame(0, Order::count());
    }

    public function test_order_is_priced_by_the_server_and_stored(): void
    {
        Event::fake([OrderStatusChanged::class]);
        $this->actingAs($this->client, 'client');

        // A total sent by the browser is ignored.
        $response = $this->postJson('/api/v1/orders', [...$this->body(), 'total' => '0.01'])
            ->assertCreated()
            ->assertJsonPath('data.status', ['code' => 'searching', 'label' => 'Kuryer axtarılır'])
            ->assertJsonPath('data.total', '15.20')   // 3 + 14 km × 0,80 + door-to-door 1
            ->assertJsonPath('data.distance_km', 14)
            ->assertJsonPath('data.can_cancel', true)
            ->assertJsonPath('data.stops.1.contact_phone', '+994557654321')
            ->assertJsonPath('data.stops.1.cash_amount', '25.00');

        $order = Order::sole();
        $this->assertMatchesRegularExpression('/^KN[A-HJ-NP-Z2-9]{8}$/', $order->tracking_id);
        $this->assertSame($response->json('data.tracking_id'), $order->tracking_id);
        $this->assertSame(['pickup', 'dropoff'], $order->stops->pluck('kind')->all());
        $this->assertSame('client', $order->events()->sole()->actor_type);
        Event::assertDispatched(OrderStatusChanged::class, fn ($e) => $e->order->is($order) && $e->from === null);
    }

    public function test_same_idempotency_key_returns_the_same_order(): void
    {
        $this->actingAs($this->client, 'client');

        $first = $this->withHeader('Idempotency-Key', 'order-key-123')->postJson('/api/v1/orders', $this->body())->assertCreated();
        $this->withHeader('Idempotency-Key', 'order-key-123')->postJson('/api/v1/orders', $this->body())
            ->assertOk()
            ->assertJsonPath('data.tracking_id', $first->json('data.tracking_id'));

        $this->assertSame(1, Order::count());
    }

    public function test_every_drop_off_needs_a_phone_and_unknown_payment_methods_are_refused(): void
    {
        $this->actingAs($this->client, 'client');
        $body = $this->body();
        $body['stops'][] = ['address' => 'Gəncə'];

        $this->postJson('/api/v1/orders', [...$body, 'payment_method' => 'bitcoin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stops.2.contact_phone', 'payment_method']);

        $this->assertSame(0, Order::count());
    }

    public function test_exact_time_needs_a_pickup_time_and_handling_flags_are_stored(): void
    {
        $this->actingAs($this->client, 'client');

        $this->postJson('/api/v1/orders', $this->body(['mode' => 'exact']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stops.0.time_window']);

        $body = $this->body(['mode' => 'exact', 'fragile' => true, 'oversize' => true]);
        $body['stops'][0]['time_window'] = 'Bu gün, 15:00';
        $body['stops'][0]['contactless'] = true;   // ignored on the pickup
        $body['stops'][1]['contactless'] = true;

        // Cash to collect is handed over in person.
        $this->postJson('/api/v1/orders', $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stops.1.contactless']);
        $body['stops'][1]['cash_amount'] = 0;

        $this->postJson('/api/v1/orders', $body)
            ->assertCreated()
            ->assertJsonPath('data.mode', 'exact')
            ->assertJsonPath('data.fragile', true)
            ->assertJsonPath('data.oversize', true)
            ->assertJsonPath('data.stops.0.contactless', false)
            ->assertJsonPath('data.stops.1.contactless', true);
    }

    public function test_promo_code_is_redeemed_once_per_order(): void
    {
        $promo = PromoCode::create(['code' => 'YAY10', 'type' => 'percent', 'value' => 10, 'max_uses' => 1]);
        $this->actingAs($this->client, 'client');

        $this->postJson('/api/v1/orders', $this->body(['promo' => 'yay10']))
            ->assertCreated()
            ->assertJsonPath('data.total', '13.68');

        $this->assertSame(1, $promo->fresh()->used_count);
        $order = Order::sole();
        $this->assertSame($promo->id, $order->promo_code_id);
        $this->assertSame('1.52', $order->discount);
        $this->assertDatabaseHas('promo_redemptions', ['promo_code_id' => $promo->id, 'client_account_id' => $this->client->id, 'order_id' => $order->id]);

        // The last use is gone: the second order is refused instead of being charged more than quoted.
        $this->postJson('/api/v1/orders', $this->body(['promo' => 'YAY10']))
            ->assertJsonPath('errors.promo.0', 'Promokodun istifadə limiti dolub.');
        $this->assertSame(1, Order::count());
    }

    public function test_clients_see_and_cancel_only_their_own_orders(): void
    {
        $other = ClientAccount::create(['phone' => '+994551112233']);
        $this->actingAs($other, 'client');
        $theirs = $this->postJson('/api/v1/orders', $this->body())->json('data.tracking_id');

        // Guards keep the signed-in user between test requests (a real request starts fresh): switch cleanly.
        Auth::forgetGuards();
        $this->actingAs($this->client, 'client');
        $mine = $this->postJson('/api/v1/orders', $this->body())->json('data.tracking_id');
        $this->assertSame([$other->id, $this->client->id], Order::orderBy('id')->pluck('client_account_id')->all());

        $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.tracking_id', $mine)
            ->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/orders/{$theirs}")->assertNotFound();
        $this->postJson("/api/v1/orders/{$theirs}/cancel")->assertNotFound();
        $this->assertSame('searching', Order::where('tracking_id', $theirs)->first()->status->value);

        $this->postJson("/api/v1/orders/{$mine}/cancel", ['reason' => 'Fikrimi dəyişdim'])
            ->assertOk()
            ->assertJsonPath('data.status.code', 'cancelled')
            ->assertJsonPath('data.cancel_reason', 'Fikrimi dəyişdim');
        $this->postJson("/api/v1/orders/{$mine}/cancel")->assertJsonValidationErrors('status');
    }

    public function test_list_filters_and_stats(): void
    {
        $this->actingAs($this->client, 'client');
        $a = $this->postJson('/api/v1/orders', $this->body())->json('data.tracking_id');
        $this->postJson('/api/v1/orders', $this->body(['stops' => [['address' => 'Sumqayıt'], ['address' => 'Xırdalan', 'contact_phone' => '0551112233']]]));
        $this->postJson("/api/v1/orders/{$a}/cancel");
        Order::where('tracking_id', '!=', $a)->update(['created_at' => now()->subDays(40)]);

        $this->getJson('/api/v1/orders?status=cancelled')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/orders?search=xırdalan')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/orders?search=%23'.strtolower($a))->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/orders?period=month')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/orders/stats')->assertExactJson(['data' => ['today' => 1, 'today_delivered' => 0, 'today_open' => 0, 'month' => 1]]);
    }
}
