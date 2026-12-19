<?php

namespace Tests\Feature\Orders;

use App\Modules\Access\Models\User;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Orders\Livewire\OrderCreate;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderStop;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Yeni sifariş: an operator enters a website order for a client who called. */
class AdminOrderCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
    }

    private function operator(): User
    {
        return User::factory()->withPermissions(['website_order_read', 'website_order_create'])->create();
    }

    private function filled()
    {
        return Livewire::test(OrderCreate::class)
            ->set('clientPhone', '050 123 45 67')
            ->set('clientName', 'Rəşad Əliyev')
            ->set('vehicle', 'moto')
            ->set('weight', '2')
            ->set('stops.0.address', 'Səttar Bəhlulzadə küçəsi 59')
            ->set('stops.1.address', 'Abay Kunanbayev küçəsi 112')
            ->set('stops.1.contact_phone', '055 765 43 21')
            ->set('stops.1.cash_amount', '20');
    }

    public function test_page_needs_the_create_permission(): void
    {
        $this->actingAs(User::factory()->withPermissions(['website_order_read'])->create());
        $this->get('/admin/website-orders/create')->assertForbidden();
        $this->get('/admin/website-orders')->assertOk()->assertDontSee('Yeni sifariş');

        $this->actingAs($this->operator());
        $this->get('/admin/website-orders')->assertOk()->assertSee('Yeni sifariş');
        $this->get('/admin/website-orders/create')->assertOk()->assertSee('Sifarişi yarat');
    }

    public function test_operator_creates_an_order_and_a_new_client_account(): void
    {
        $operator = $this->operator();
        $this->actingAs($operator);

        $this->filled()->assertSee('yeni fərdi hesab yaradılacaq')->call('save')->assertHasNoErrors()->assertRedirect();

        $client = ClientAccount::where('phone', '+994501234567')->firstOrFail();
        $this->assertSame('Rəşad Əliyev', $client->name);

        $order = Order::with('stops', 'events')->firstOrFail();
        $this->assertSame($client->id, $order->client_account_id);
        $this->assertSame('moto', $order->vehicle instanceof \BackedEnum ? $order->vehicle->value : $order->vehicle);
        $this->assertSame(['Səttar Bəhlulzadə küçəsi 59', 'Abay Kunanbayev küçəsi 112'], $order->stops->sortBy('position')->pluck('address')->all());
        $this->assertSame('+994557654321', $order->stops->firstWhere('position', 1)->contact_phone);
        $this->assertEquals(20, $order->stops->firstWhere('position', 1)->cash_amount);
        // the first event names the operator, not the client
        $this->assertSame(['staff', $operator->id], [$order->events->first()->actor_type, $order->events->first()->actor_id]);
    }

    public function test_an_existing_client_gets_the_order_and_a_pin_sets_the_point(): void
    {
        $this->actingAs($this->operator());
        $client = ClientAccount::create(['phone' => '+994501234567', 'name' => 'Aysel']);

        $this->filled()
            ->assertSee('Mövcud müştəri')
            ->call('setPin', 1, 40.4295, 49.8497)
            ->assertSet('stops.1.address', 'Abay Kunanbayev küçəsi 112')
            ->assertSet('stops.1.lat', 40.4295)
            ->call('save')->assertHasNoErrors();

        $this->assertSame(1, ClientAccount::count());
        $this->assertSame($client->id, Order::firstOrFail()->client_account_id);
        $point = OrderStop::query()->where('position', 1)->selectRaw('ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng')->first();
        $this->assertEqualsWithDelta(40.4295, (float) $point->lat, 0.000001);
        $this->assertEqualsWithDelta(49.8497, (float) $point->lng, 0.000001);
    }

    public function test_the_website_rules_apply(): void
    {
        $this->actingAs($this->operator());

        $this->filled()->set('stops.1.contact_phone', '')->call('save')->assertHasErrors(['stops.1.contact_phone']);
        $this->filled()->set('clientPhone', 'abc')->call('save')->assertHasErrors(['clientPhone']);
        $this->filled()->set('weight', '31')->call('save')->assertHasErrors(['weight']);
        $this->filled()->set('paymentMethod', 'balance')->call('save')->assertHasErrors(['paymentMethod']);

        // a pin outside Azerbaijan is ignored
        $this->filled()->call('setPin', 1, 41.72, 44.50)->assertSet('stops.1.lat', null);

        $this->assertSame(0, Order::count());
    }

    public function test_a_deactivated_client_cannot_order(): void
    {
        $this->actingAs($this->operator());
        ClientAccount::create(['phone' => '+994501234567', 'status' => false]);

        $this->filled()->call('save')->assertHasErrors(['clientPhone']);
        $this->assertSame(0, Order::count());
    }
}
