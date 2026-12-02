<?php

namespace Tests\Feature\Clients;

use App\Modules\Access\Models\User;
use App\Modules\Clients\Enums\TeamRole;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Livewire\ClientInvoices as InvoicesPage;
use App\Modules\Orders\Models\ClientInvoice;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\ClientInvoices;
use App\Modules\Orders\Services\OrderPlacement;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use App\Shared\Sms\SmsGateway;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\Support\FakeSmsGateway;
use Tests\TestCase;

class BusinessAccountTest extends TestCase
{
    use RefreshDatabase;

    private ClientAccount $business;

    private FakeSmsGateway $sms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
        $this->app->instance(SmsGateway::class, $this->sms = new FakeSmsGateway);
        $this->business = ClientAccount::create(['phone' => '+994501234567', 'name' => 'Bazar MMC', 'type' => 'business']);
        $this->withHeaders(['Origin' => 'http://localhost:3000', 'Accept-Language' => 'az']);
    }

    private function orderBody(): array
    {
        return [
            'vehicle' => 'moto', 'mode' => 'fast', 'weight' => 2, 'payment_method' => 'cash',
            'stops' => [['address' => 'Nizami küç. 203'], ['address' => 'Ağ Şəhər', 'contact_phone' => '+994557654321']],
        ];
    }

    private function as(ClientAccount $account): static
    {
        Auth::forgetGuards();

        return $this->actingAs($account->fresh(), 'client');
    }

    private function member(TeamRole $role, string $phone = '+994507654321'): ClientAccount
    {
        $this->as($this->business)->postJson('/api/v1/team', ['phone' => $phone, 'name' => 'Aysel', 'role' => $role->value])->assertCreated();

        return ClientAccount::where('phone', $phone)->sole();
    }

    public function test_admin_adds_members_who_act_for_the_business(): void
    {
        $operator = $this->member(TeamRole::Operator);
        $this->assertSame($this->business->id, $operator->business_id);
        $this->assertStringContainsString('Bazar MMC', collect($this->sms->sent)->where('phone', '+994507654321')->last()['message']);

        $this->as($operator)->getJson('/api/v1/me')
            ->assertJsonPath('data.type', 'business')
            ->assertJsonPath('data.role', 'operator')
            ->assertJsonPath('data.business.name', 'Bazar MMC');

        // The operator's order belongs to the business; the owner sees it.
        $tracking = $this->postJson('/api/v1/orders', $this->orderBody())->assertCreated()->json('data.tracking_id');
        $order = Order::where('tracking_id', $tracking)->sole();
        $this->assertSame($this->business->id, $order->client_account_id);
        $this->assertSame($operator->id, $order->placed_by_id);
        $this->as($this->business)->getJson('/api/v1/orders')->assertJsonPath('meta.total', 1);

        // Operators cannot manage the team or keys.
        $this->as($operator)->getJson('/api/v1/team')->assertForbidden();
        $this->postJson('/api/v1/api-keys', ['name' => 'x'])->assertForbidden();
    }

    public function test_finance_members_read_but_do_not_order(): void
    {
        $finance = $this->member(TeamRole::Finance);
        $this->as($finance)->getJson('/api/v1/orders')->assertOk();
        $this->postJson('/api/v1/orders', $this->orderBody())->assertForbidden();
        $this->getJson('/api/v1/invoices')->assertOk();
        $this->getJson('/api/v1/addresses')->assertForbidden();
    }

    public function test_accounts_in_use_cannot_be_added_and_other_teams_are_unreachable(): void
    {
        $busy = ClientAccount::create(['phone' => '+994551112233']);
        app(OrderPlacement::class)->place($busy, $this->orderBody());
        $this->as($this->business)->postJson('/api/v1/team', ['phone' => '+994551112233', 'role' => 'operator'])->assertJsonValidationErrors('phone');

        $other = ClientAccount::create(['phone' => '+994709998877', 'name' => 'Digər', 'type' => 'business']);
        $theirs = $this->as($other)->postJson('/api/v1/team', ['phone' => '+994701112233', 'role' => 'operator'])->assertCreated()->json('data.id');

        $this->as($this->business)->patchJson("/api/v1/team/{$theirs}", ['role' => 'admin'])->assertNotFound();
        $this->deleteJson("/api/v1/team/{$theirs}")->assertNotFound();
        $this->assertSame(TeamRole::Operator, ClientAccount::find($theirs)->team_role);
    }

    public function test_removed_member_loses_access_to_business_orders(): void
    {
        $operator = $this->member(TeamRole::Operator);
        app(OrderPlacement::class)->place($this->business, $this->orderBody());

        $this->as($this->business)->deleteJson("/api/v1/team/{$operator->id}")->assertNoContent();
        $this->as($operator)->getJson('/api/v1/orders')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/me')->assertJsonPath('data.type', 'individual')->assertJsonPath('data.business', null);
    }

    public function test_personal_accounts_have_no_team_or_keys(): void
    {
        $this->as(ClientAccount::create(['phone' => '+994551234567']));
        $this->getJson('/api/v1/team')->assertForbidden();
        $this->getJson('/api/v1/api-keys')->assertForbidden();
        $this->getJson('/api/v1/invoices')->assertForbidden();
    }

    public function test_api_key_places_and_reads_orders_but_cannot_touch_the_account(): void
    {
        $created = $this->as($this->business)->postJson('/api/v1/api-keys', ['name' => 'Mağaza'])->assertCreated();
        $token = $created->json('data.token');
        $this->assertMatchesRegularExpression('/^\d+\|kn_/', $token); // Sanctum: <id>|<prefix><secret>
        $this->assertArrayNotHasKey('token', $this->getJson('/api/v1/api-keys')->json('data.0'));

        Auth::forgetGuards();
        $this->flushSession();
        $bearer = ['Authorization' => "Bearer {$token}", 'Origin' => 'https://shop.example'];

        $tracking = $this->withHeaders($bearer)->postJson('/api/v1/orders', $this->orderBody())->assertCreated()->json('data.tracking_id');
        $this->assertSame($this->business->id, Order::where('tracking_id', $tracking)->value('client_account_id'));
        $this->withHeaders($bearer)->getJson('/api/v1/orders')->assertJsonPath('meta.total', 1);

        $this->withHeaders($bearer)->getJson('/api/v1/me')->assertForbidden();
        $this->withHeaders($bearer)->postJson('/api/v1/api-keys', ['name' => 'new'])->assertForbidden();
        $this->withHeaders($bearer)->getJson('/api/v1/invoices')->assertForbidden();

        // Revoked → unauthorised.
        Auth::forgetGuards();
        $this->as($this->business)->deleteJson('/api/v1/api-keys/'.$created->json('data.id'))->assertNoContent();
        Auth::forgetGuards();
        $this->withHeaders($bearer)->getJson('/api/v1/orders')->assertUnauthorized();
    }

    public function test_monthly_statement_covers_delivered_orders_once(): void
    {
        $month = CarbonImmutable::parse('2026-10-15 12:00', 'Asia/Baku');
        $make = function (string $deliveredAt, OrderStatus $status = OrderStatus::Delivered) {
            $order = app(OrderPlacement::class)->place($this->business, $this->orderBody())[0];
            $order->forceFill(['status' => $status, 'delivered_at' => CarbonImmutable::parse($deliveredAt, 'Asia/Baku')->utc()])->save();

            return $order;
        };
        $a = $make('2026-10-01 00:30');        // Baku time, still October
        $b = $make('2026-10-31 23:30');
        $make('2026-11-01 00:10');             // November
        $make('2026-10-10 10:00', OrderStatus::Cancelled);

        $issued = app(ClientInvoices::class)->issueForMonth($month);
        $this->assertCount(1, $issued);
        $invoice = $issued->first();
        $this->assertSame('INV-202610-'.sprintf('%05d', $this->business->id), $invoice->number);
        $this->assertSame(2, $invoice->orders_count);
        $this->assertSame(number_format((float) $a->total + (float) $b->total, 2, '.', ''), $invoice->total);

        $this->assertCount(0, app(ClientInvoices::class)->issueForMonth($month));
        $this->assertSame(1, ClientInvoice::count());

        $this->as($this->business)->getJson('/api/v1/invoices')->assertJsonPath('data.0.number', $invoice->number);
        $this->getJson("/api/v1/invoices/{$invoice->number}")->assertJsonCount(2, 'data.orders');

        $other = ClientAccount::create(['phone' => '+994709998877', 'type' => 'business']);
        $this->as($other)->getJson("/api/v1/invoices/{$invoice->number}")->assertNotFound();
    }

    public function test_staff_see_teams_and_issue_statements(): void
    {
        $operator = $this->member(TeamRole::Operator);
        $order = app(OrderPlacement::class)->place($operator, $this->orderBody())[0];
        $order->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => now()->subMonthNoOverflow()])->save();
        Auth::forgetGuards();

        $this->actingAs(User::factory()->withPermissions(['client_account_read'])->create());
        $this->get('/admin/client-accounts')->assertOk()->assertSee('Bazar MMC')->assertSee('1 üzv');

        $this->actingAs(User::factory()->withPermissions(['website_invoice_read'])->create());
        $this->get('/admin/website-invoices')->assertOk();
        Livewire::test(InvoicesPage::class)->call('issue')->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['website_invoice_read', 'website_invoice_create'])->create());
        Livewire::test(InvoicesPage::class)->call('issue')->assertHasNoErrors()->assertSee('INV-');
        $this->assertSame(1, ClientInvoice::count());
    }
}
