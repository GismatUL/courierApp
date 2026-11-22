<?php

namespace Tests\Feature\Clients;

use App\Modules\Access\Database\Seeders\StaffSeeder;
use App\Modules\Access\Models\User;
use App\Modules\Clients\Livewire\ClientAccounts;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Models\Payment;
use App\Modules\Clients\Models\WalletTransaction;
use App\Modules\Clients\Payments\TestPaymentProvider;
use App\Modules\Clients\Services\Wallet;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Services\CourierService;
use App\Modules\Network\Models\Hub;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderWorkflow;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class WalletPaymentTest extends TestCase
{
    use RefreshDatabase;

    private ClientAccount $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PricingSeeder::class, StaffSeeder::class]);
        $this->client = ClientAccount::create(['phone' => '+994501234567', 'name' => 'Rəşad']);
        $this->withHeaders(['Origin' => 'http://localhost:3000', 'Accept-Language' => 'az']);
        $this->actingAs($this->client, 'client');
    }

    private function order(string $method): TestResponse
    {
        return $this->postJson('/api/v1/orders', [
            'vehicle' => 'moto', 'mode' => 'fast', 'weight' => 2, 'payment_method' => $method,
            'stops' => [['address' => 'Nizami küç. 203'], ['address' => 'Ağ Şəhər', 'contact_phone' => '+994557654321']],
        ]);
    }

    private function balance(): string
    {
        return $this->getJson('/api/v1/wallet')->json('data.balance');
    }

    private function courier(): Courier
    {
        $hub = Hub::firstOrCreate(['name' => 'Bakı'], ['address' => 'Nizami 1', 'latitude' => 40.4, 'longitude' => 49.8]);

        return app(CourierService::class)->save(
            null,
            ['name' => 'Nazim Əliyev', 'email' => 'nazim'.uniqid().'@kuryer.test', 'mobile' => '994501112233', 'password' => 'courier-pass-1', 'status' => true],
            ['hub_id' => $hub->id, 'type' => 'company', 'car_type' => 'motorbike', 'min_delivery_parcel' => 0, 'opening_balance' => 0],
        );
    }

    public function test_card_top_up_credits_the_wallet_once(): void
    {
        $this->postJson('/api/v1/wallet/top-up', ['amount' => 0.5])->assertJsonValidationErrors('amount');
        $this->postJson('/api/v1/wallet/top-up', ['amount' => 6000])->assertJsonValidationErrors('amount');

        $start = $this->postJson('/api/v1/wallet/top-up', ['amount' => 50])->assertCreated();
        $id = $start->json('data.id');
        $this->assertSame("http://localhost:3000/payments/test?payment={$id}", $start->json('data.checkout_url'));
        $this->assertSame('0.00', $this->balance());

        $this->postJson("/api/v1/payments/{$id}/test-result", ['success' => true])->assertOk()->assertJsonPath('data.status', 'succeeded');
        $this->postJson("/api/v1/payments/{$id}/test-result", ['success' => true])->assertJsonValidationErrors('success');
        $this->assertSame('50.00', $this->balance());
        $this->getJson('/api/v1/wallet')->assertJsonPath('data.transactions.0.type', 'top_up')->assertJsonPath('data.transactions.0.balance_after', '50.00');

        $failed = $this->postJson('/api/v1/wallet/top-up', ['amount' => 20])->json('data.id');
        $this->postJson("/api/v1/payments/{$failed}/test-result", ['success' => false])->assertJsonPath('data.status', 'failed');
        $this->assertSame('50.00', $this->balance());
    }

    public function test_balance_order_is_debited_and_refunded_on_cancel(): void
    {
        $this->order('balance')->assertJsonValidationErrors('payment_method');
        $this->assertSame(0, Order::count());

        app(Wallet::class)->credit($this->client, '100.00', 'adjustment', note: 'Test');
        $order = $this->order('balance')->assertCreated()->assertJsonPath('data.payment_status', 'paid');
        $total = $order->json('data.total');
        $this->assertSame(number_format(100 - (float) $total, 2, '.', ''), $this->balance());

        $this->postJson('/api/v1/orders/'.$order->json('data.tracking_id').'/cancel')->assertOk();
        $this->assertSame('100.00', $this->balance());
        $this->assertSame('refunded', Order::sole()->payment_status);
        $this->assertSame(['refund', 'order', 'adjustment'], WalletTransaction::orderByDesc('id')->pluck('type')->all());
    }

    public function test_card_order_waits_for_payment_before_dispatch(): void
    {
        $staff = User::factory()->withPermissions(['website_order_dispatch'])->create();
        $this->order('card')->assertCreated()->assertJsonPath('data.payment_status', 'pending')->assertJsonPath('data.can_pay', true);
        $order = Order::sole();
        $checkout = $this->postJson("/api/v1/orders/{$order->tracking_id}/pay")->assertCreated();
        $paymentId = $checkout->json('data.id');
        $this->assertStringContainsString('/payments/test?payment=', $checkout->json('data.checkout_url'));

        try {
            app(OrderWorkflow::class)->assign($order, $this->courier(), $staff);
            $this->fail('A card order without payment was assigned.');
        } catch (ValidationException) {
        }

        $this->postJson("/api/v1/payments/{$paymentId}/test-result", ['success' => true])->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('0.00', $this->balance());

        app(OrderWorkflow::class)->assign($order, $this->courier(), $staff);
        $this->postJson("/api/v1/orders/{$order->tracking_id}/pay")->assertJsonValidationErrors('payment');
    }

    public function test_failed_card_payment_can_be_retried_and_a_paid_cancelled_order_is_refunded(): void
    {
        $tracking = $this->order('card')->json('data.tracking_id');
        $first = $this->postJson("/api/v1/orders/{$tracking}/pay")->json('data.id');
        $this->postJson("/api/v1/payments/{$first}/test-result", ['success' => false]);
        $this->assertSame('pending', Order::sole()->payment_status);

        $retry = $this->postJson("/api/v1/orders/{$tracking}/pay")->assertCreated()->json('data.id');
        $this->postJson("/api/v1/orders/{$tracking}/cancel")->assertOk();

        // Paid after it was cancelled: the money goes to the wallet.
        $this->postJson("/api/v1/payments/{$retry}/test-result", ['success' => true])->assertOk();
        $this->assertSame('refunded', Order::sole()->payment_status);
        $this->assertSame(Order::sole()->total, $this->balance());
    }

    public function test_payments_and_wallets_are_private_to_the_account(): void
    {
        $id = $this->postJson('/api/v1/wallet/top-up', ['amount' => 10])->json('data.id');

        Auth::forgetGuards();
        $this->actingAs(ClientAccount::create(['phone' => '+994507654321']), 'client');
        $this->getJson("/api/v1/payments/{$id}")->assertNotFound();
        $this->postJson("/api/v1/payments/{$id}/test-result", ['success' => true])->assertNotFound();
        $this->assertSame('0.00', $this->balance());
        $this->assertSame('pending', Payment::sole()->status);
    }

    public function test_wallet_never_goes_below_zero_and_repeats_are_ignored(): void
    {
        $wallet = app(Wallet::class);
        $first = $wallet->credit($this->client, '10.00', 'adjustment', $this->client);
        $again = $wallet->credit($this->client, '10.00', 'adjustment', $this->client);
        $this->assertSame($first->id, $again->id);
        $this->assertSame('10.00', $this->client->fresh()->balance);

        $this->expectException(ValidationException::class);
        $wallet->debit($this->client, '10.01', 'order');
    }

    public function test_staff_correct_a_balance_with_a_reason(): void
    {
        $this->actingAs(User::factory()->withPermissions(['client_account_read'])->create());
        Livewire::test(ClientAccounts::class)->call('openWallet', $this->client->id)->assertForbidden();

        $staff = User::factory()->withPermissions(['client_account_read', 'client_wallet_update'])->create();
        $this->actingAs($staff);
        Livewire::test(ClientAccounts::class)
            ->call('openWallet', $this->client->id)
            ->set('walletAmount', '25.50')->call('adjustBalance')->assertHasErrors('walletNote')
            ->set('walletNote', 'Bank köçürməsi')->call('adjustBalance')->assertHasNoErrors()
            ->call('openWallet', $this->client->id)
            ->set('walletAmount', '-30')->set('walletNote', 'Səhv')->call('adjustBalance')->assertHasErrors('walletAmount');

        $this->assertSame('25.50', $this->client->fresh()->balance);
        $this->assertSame($staff->id, WalletTransaction::sole()->created_by);
    }

    public function test_test_provider_refuses_production(): void
    {
        $this->expectException(RuntimeException::class);
        new TestPaymentProvider('https://kuryer.net', true);
    }
}
