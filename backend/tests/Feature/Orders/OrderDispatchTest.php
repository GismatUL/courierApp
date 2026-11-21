<?php

namespace Tests\Feature\Orders;

use App\Modules\Access\Database\Seeders\StaffSeeder;
use App\Modules\Access\Models\User;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Services\CourierService;
use App\Modules\Network\Models\Hub;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Events\OrderStatusChanged;
use App\Modules\Orders\Livewire\Orders;
use App\Modules\Orders\Livewire\OrderShow;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderPlacement;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class OrderDispatchTest extends TestCase
{
    use RefreshDatabase;

    private ClientAccount $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PricingSeeder::class, StaffSeeder::class]);
        $this->client = ClientAccount::create(['phone' => '+994501234567', 'name' => 'Rəşad']);
    }

    private function order(): Order
    {
        return app(OrderPlacement::class)->place($this->client, [
            'vehicle' => 'moto', 'mode' => 'fast', 'weight' => 2, 'payment_method' => 'cash',
            'stops' => [['address' => 'Nizami küç. 203'], ['address' => 'Ağ Şəhər', 'contact_phone' => '+994557654321']],
        ])[0];
    }

    private function courier(bool $active = true): Courier
    {
        $hub = Hub::firstOrCreate(['name' => 'Bakı'], ['address' => 'Nizami 1', 'latitude' => 40.4, 'longitude' => 49.8]);

        return app(CourierService::class)->save(
            null,
            ['name' => 'Nazim Əliyev', 'email' => 'nazim'.uniqid().'@kuryer.test', 'mobile' => '994501112233', 'password' => 'courier-pass-1', 'status' => $active],
            ['hub_id' => $hub->id, 'type' => 'company', 'car_type' => 'motorbike', 'min_delivery_parcel' => 0, 'opening_balance' => 0],
        );
    }

    private function dispatcher(array $extra = []): User
    {
        return User::factory()->withPermissions(['website_order_read', 'website_order_dispatch', ...$extra])->create();
    }

    public function test_pages_need_the_read_permission(): void
    {
        $order = $this->order();
        $this->get('/admin/website-orders')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->withPermissions(['hub_read'])->create());
        $this->get('/admin/website-orders')->assertForbidden();
        $this->get("/admin/website-orders/{$order->id}")->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['website_order_read'])->create());
        $this->get('/admin/website-orders')->assertOk()->assertSee($order->tracking_id);
        $this->get("/admin/website-orders/{$order->id}")->assertOk()->assertSee('Ağ Şəhər');
    }

    public function test_full_dispatch_flow_is_logged(): void
    {
        Event::fake([OrderStatusChanged::class]);
        $order = $this->order();
        $courier = $this->courier();
        $staff = $this->dispatcher();
        $this->actingAs($staff);

        Livewire::test(OrderShow::class, ['order' => $order])
            ->set('courierId', (string) $courier->id)->call('assign')->assertHasNoErrors()
            ->call('pickUp')
            ->call('deliver');

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame($courier->id, $order->delivery_man_id);
        $this->assertNotNull($order->assigned_at);
        $this->assertNotNull($order->picked_up_at);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame(
            [[null, 'searching', 'client'], ['searching', 'assigned', 'staff'], ['assigned', 'picked_up', 'staff'], ['picked_up', 'delivered', 'staff']],
            $order->events->map(fn ($e) => [$e->from_status?->value, $e->status->value, $e->actor_type])->all(),
        );
        $this->assertSame($staff->id, $order->events->last()->actor_id);
        Event::assertDispatchedTimes(OrderStatusChanged::class, 4);
    }

    public function test_steps_cannot_be_skipped_or_repeated(): void
    {
        $order = $this->order();
        $this->actingAs($this->dispatcher());

        Livewire::test(OrderShow::class, ['order' => $order])->call('deliver')->assertHasErrors('status');
        Livewire::test(OrderShow::class, ['order' => $order])->call('pickUp')->assertHasErrors('status');
        $this->assertSame(OrderStatus::Searching, $order->fresh()->status);
    }

    public function test_inactive_couriers_cannot_be_assigned_and_unassign_requeues(): void
    {
        $order = $this->order();
        $this->actingAs($this->dispatcher());

        Livewire::test(OrderShow::class, ['order' => $order])
            ->set('courierId', (string) $this->courier(active: false)->id)->call('assign')->assertHasErrors('courier');
        $this->assertSame(OrderStatus::Searching, $order->fresh()->status);

        Livewire::test(OrderShow::class, ['order' => $order])
            ->set('courierId', (string) $this->courier()->id)->call('assign')
            ->set('note', 'Kuryerin maşını xarab oldu')->call('unassign');

        $order->refresh();
        $this->assertSame(OrderStatus::Searching, $order->status);
        $this->assertNull($order->delivery_man_id);
        $this->assertSame('Kuryerin maşını xarab oldu', $order->events->last()->note);
    }

    public function test_cancelling_needs_its_own_permission_and_a_reason(): void
    {
        $order = $this->order();

        $this->actingAs($this->dispatcher());
        Livewire::test(OrderShow::class, ['order' => $order])->set('note', 'Dublikat')->call('cancel')->assertForbidden();

        $this->actingAs($this->dispatcher(['website_order_cancel']));
        Livewire::test(OrderShow::class, ['order' => $order])->call('cancel')->assertHasErrors('note')
            ->set('note', 'Müştəri zəng edib ləğv etdi')->call('cancel')->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame('staff', $order->cancelled_by);
    }

    public function test_reading_staff_cannot_dispatch(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->withPermissions(['website_order_read'])->create());

        Livewire::test(OrderShow::class, ['order' => $order])->set('courierId', (string) $this->courier()->id)->call('assign')->assertForbidden();
        $this->assertSame(OrderStatus::Searching, $order->fresh()->status);
    }

    public function test_client_cannot_cancel_after_pickup(): void
    {
        $order = $this->order();
        $this->actingAs($this->dispatcher());
        Livewire::test(OrderShow::class, ['order' => $order])->set('courierId', (string) $this->courier()->id)->call('assign')->call('pickUp');

        $this->actingAs($this->client, 'client')->withHeader('Origin', 'http://localhost:3000')
            ->postJson("/api/v1/orders/{$order->tracking_id}/cancel")
            ->assertJsonValidationErrors('status');
        $this->assertSame(OrderStatus::PickedUp, $order->fresh()->status);
    }

    public function test_list_filters(): void
    {
        $waiting = $this->order();
        $other = $this->order();
        $this->actingAs($this->dispatcher(['website_order_cancel']));
        Livewire::test(OrderShow::class, ['order' => $other])->set('note', 'Test')->call('cancel');

        Livewire::test(Orders::class)
            ->set('status', 'searching')
            ->assertSee($waiting->tracking_id)->assertDontSee($other->tracking_id)
            ->call('resetFilters')
            ->set('search', strtolower($other->tracking_id))
            ->assertSee($other->tracking_id)->assertDontSee($waiting->tracking_id);
    }
}
