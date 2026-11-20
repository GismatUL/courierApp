<?php

namespace Tests\Feature\Parcels;

use App\Modules\Access\Models\User;
use App\Modules\Couriers\Enums\BalanceChannel;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Services\CourierBalance;
use App\Modules\Network\Models\Hub;
use App\Modules\Network\Models\RejectReason;
use App\Modules\Parcels\Enums\ParcelStatus;
use App\Modules\Parcels\Livewire\ParcelActionPanel;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Models\ParcelProof;
use App\Modules\Parcels\Services\ParcelWorkflow;
use App\Modules\Parcels\Workflow\ParcelActions;
use App\Shared\Sms\SmsGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ParcelWorkflowTest extends TestCase
{
    use CreatesParcels, RefreshDatabase;

    private ParcelWorkflow $workflow;

    private Courier $courier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpParcels();
        $this->workflow = app(ParcelWorkflow::class);
        $this->courier = $this->courier();
    }

    private function act(Parcel $parcel, string $action, array $input = []): Parcel
    {
        $this->workflow->apply($parcel, $action, $input, $this->admin->id);

        return $parcel->refresh();
    }

    /** Pending → warehouse → courier assigned → out for delivery. Total to collect is 25.00. */
    private function outForDelivery(): Parcel
    {
        $parcel = $this->parcel();
        $this->act($parcel, 'received_warehouse', ['hub_id' => $this->hub->id]);
        $this->act($parcel, 'assign_delivery', ['delivery_man_id' => $this->courier->id]);

        return $this->act($parcel, 'out_for_delivery');
    }

    private function assertRefused(callable $callback, string $field = 'action'): void
    {
        try {
            $callback();
            $this->fail('Expected a validation error.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    public function test_every_action_targets_a_known_status_and_starts_from_known_statuses(): void
    {
        foreach (ParcelActions::all() as $key => $action) {
            $this->assertNotEmpty($action['from'], $key);
            $this->assertEmpty(array_diff($action['required'], $action['fields']), $key);
        }
        $this->assertSame([], ParcelActions::availableFor(ParcelStatus::Delivered));
        $this->assertArrayHasKey('assign_pickup', ParcelActions::availableFor(ParcelStatus::Pending));
    }

    public function test_delivery_path_logs_each_step_and_credits_the_courier_per_channel(): void
    {
        $parcel = $this->outForDelivery();
        $this->assertSame(ParcelStatus::OutForDelivery, $parcel->status);
        $this->assertSame($this->hub->id, $parcel->hub_id);
        $this->assertSame($this->courier->id, $parcel->delivery_man_id);

        $parcel = $this->act($parcel, 'delivered', ['cash_pay' => 15, 'pos_pay' => 10, 'note' => 'Qapıda']);

        $this->assertSame(ParcelStatus::Delivered, $parcel->status);
        $this->assertNotNull($parcel->delivered_at);
        $this->courier->refresh();
        $this->assertSame('15.00', $this->courier->balance_cash);
        $this->assertSame('10.00', $this->courier->balance_pos);
        $this->assertSame('0.00', $this->courier->balance_card);
        $this->assertEquals([15, 10, 0], [(float) $parcel->proof->cash_pay, (float) $parcel->proof->pos_pay, (float) $parcel->proof->card_pay]);

        $events = $parcel->events()->get();
        $this->assertSame(['delivered', 'out_for_delivery', 'assign_delivery', 'received_warehouse', 'create'], $events->pluck('action')->all());
        $this->assertSame(ParcelStatus::OutForDelivery, $events[0]->from_status);
        $this->assertSame(ParcelStatus::OutForDelivery->value, $events[0]->before['status']);
        $this->assertSame($this->courier->id, $events[0]->delivery_man_id);
        $this->assertSame($this->admin->id, $events[0]->actor_user_id);
    }

    public function test_transitions_outside_the_table_are_refused(): void
    {
        $parcel = $this->parcel();

        $this->assertRefused(fn () => $this->act($parcel, 'delivered', ['cash_pay' => 25]));
        $this->assertRefused(fn () => $this->act($parcel, 'out_for_delivery'));
        $this->assertSame(ParcelStatus::Pending, $parcel->refresh()->status);
        $this->assertSame(1, $parcel->events()->count());

        $this->expectException(\InvalidArgumentException::class);
        $this->act($parcel, 'teleport');
    }

    public function test_action_input_is_validated(): void
    {
        $parcel = $this->parcel();
        $inactive = $this->courier('Passiv', active: false);
        $closedHub = Hub::create(['name' => 'Gəncə', 'address' => 'Gəncə', 'latitude' => 40.6, 'longitude' => 46.3, 'status' => false]);

        $this->assertRefused(fn () => $this->act($parcel, 'assign_pickup'), 'delivery_man_id');
        $this->assertRefused(fn () => $this->act($parcel, 'assign_pickup', ['delivery_man_id' => $inactive->id]), 'delivery_man_id');
        $this->assertRefused(fn () => $this->act($parcel, 'received_warehouse', ['hub_id' => $closedHub->id]), 'hub_id');

        $this->act($parcel, 'received_warehouse', ['hub_id' => $this->hub->id]);
        $this->assertRefused(fn () => $this->act($parcel, 'transfer_to_hub', ['hub_id' => $this->hub->id]), 'hub_id');
    }

    public function test_delivered_requires_the_payment_split_to_equal_the_amount_to_collect(): void
    {
        $parcel = $this->outForDelivery();

        $this->assertRefused(fn () => $this->act($parcel, 'delivered', ['cash_pay' => 20]), 'cash_pay');
        $this->assertRefused(fn () => $this->act($parcel, 'delivered', ['cash_pay' => 20, 'card_pay' => 10]), 'cash_pay');
        $this->assertRefused(fn () => $this->act($parcel, 'delivered', ['cash_pay' => -5, 'card_pay' => 30]), 'cash_pay');
        $this->assertSame('0.00', $this->courier->refresh()->currentBalance());

        $this->act($parcel, 'delivered', ['card_pay' => '25.00']);
        $this->assertSame('25.00', $this->courier->refresh()->balance_card);
    }

    public function test_partial_delivery_cannot_collect_more_than_the_total(): void
    {
        $parcel = $this->outForDelivery();

        $this->assertRefused(fn () => $this->act($parcel, 'partial_delivered', ['collected' => 26]), 'collected');
        $this->act($parcel, 'partial_delivered', ['collected' => 10]);

        $this->assertSame(ParcelStatus::PartialDelivered, $parcel->status);
        $this->assertSame('10.00', $this->courier->refresh()->balance_cash);
    }

    public function test_return_path_to_the_merchant(): void
    {
        $reason = RejectReason::firstOrFail();
        $parcel = $this->outForDelivery();

        $this->act($parcel, 'return_to_courier', ['reject_reason_id' => $reason->id]);
        $this->assertSame($reason->id, $parcel->reject_reason_id);
        $this->act($parcel, 'assign_return', ['delivery_man_id' => $this->courier->id]);
        $this->act($parcel, 'return_reschedule', ['delivery_man_id' => $this->courier->id, 'date' => now()->addDay()->toDateString()]);
        $this->act($parcel, 'return_received_by_merchant');

        $this->assertSame(ParcelStatus::ReturnReceivedByMerchant, $parcel->status);
        $this->assertSame(now()->addDay()->toDateString(), $parcel->events()->where('action', 'return_reschedule')->first()->meta['date']);
    }

    public function test_undo_reverts_only_the_latest_event(): void
    {
        $parcel = $this->parcel();
        $this->assertRefused(fn () => $this->workflow->undo($parcel, $this->admin->id));

        $this->act($parcel, 'received_warehouse', ['hub_id' => $this->hub->id]);
        $this->act($parcel, 'assign_delivery', ['delivery_man_id' => $this->courier->id]);

        $this->workflow->undo($parcel, $this->admin->id);
        $parcel->refresh();
        $this->assertSame(ParcelStatus::ReceivedWarehouse, $parcel->status);
        $this->assertNull($parcel->delivery_man_id);
        $this->assertSame($this->hub->id, $parcel->hub_id);

        $this->workflow->undo($parcel, $this->admin->id);
        $parcel->refresh();
        $this->assertSame(ParcelStatus::Pending, $parcel->status);
        $this->assertNull($parcel->hub_id);

        $this->assertRefused(fn () => $this->workflow->undo($parcel, $this->admin->id));
        $this->assertSame(['undo', 'undo', 'assign_delivery', 'received_warehouse', 'create'], $parcel->events()->pluck('action')->all());
        $this->assertSame(2, $parcel->events()->where('reverted', true)->count());
    }

    public function test_undoing_a_delivery_takes_the_money_back_and_removes_the_proof(): void
    {
        $parcel = $this->act($this->outForDelivery(), 'delivered', ['cash_pay' => 25]);
        $this->assertSame('25.00', $this->courier->refresh()->balance_cash);

        $this->workflow->undo($parcel, $this->admin->id);

        $this->assertSame(ParcelStatus::OutForDelivery, $parcel->refresh()->status);
        $this->assertNull($parcel->delivered_at);
        $this->assertSame('0.00', $this->courier->refresh()->balance_cash);
        $this->assertSame(0, ParcelProof::where('parcel_id', $parcel->id)->count());
    }

    public function test_a_delivery_cannot_be_undone_once_the_cash_has_been_handed_in(): void
    {
        $parcel = $this->act($this->outForDelivery(), 'delivered', ['cash_pay' => 25]);
        app(CourierBalance::class)->debit($this->courier->refresh(), BalanceChannel::Cash, 25);

        $this->assertRefused(fn () => $this->workflow->undo($parcel, $this->admin->id));
        $this->assertSame(ParcelStatus::Delivered, $parcel->refresh()->status);
        $this->assertSame(1, ParcelProof::where('parcel_id', $parcel->id)->count());
    }

    public function test_bulk_applies_per_parcel_and_reports_failures(): void
    {
        $a = $this->parcel();
        $b = $this->parcel();
        $this->act($b, 'received_warehouse', ['hub_id' => $this->hub->id]);
        $this->act($b, 'assign_delivery', ['delivery_man_id' => $this->courier->id]);

        $result = $this->workflow->bulk([" {$a->tracking_id} ", $b->tracking_id, $a->tracking_id, 'KN000000C0000000', ''], 'received_warehouse', ['hub_id' => $this->hub->id], $this->admin->id);

        $this->assertSame([$a->tracking_id], $result['done']);
        $this->assertSame([$b->tracking_id, 'KN000000C0000000'], array_keys($result['failed']));
        $this->assertSame('Paket tapılmadı.', $result['failed']['KN000000C0000000']);
        $this->assertSame(ParcelStatus::ReceivedWarehouse, $a->refresh()->status);
        $this->assertSame(ParcelStatus::DeliverymanAssigned, $b->refresh()->status);
    }

    public function test_sms_goes_only_to_the_ticked_recipients_the_action_allows(): void
    {
        $sms = new class implements SmsGateway
        {
            public array $sent = [];

            public function send(string $phone, string $message): void
            {
                $this->sent[] = [$phone, $message];
            }
        };
        $this->app->instance(SmsGateway::class, $sms);
        $parcel = $this->parcel();

        $this->act($parcel, 'received_warehouse', ['hub_id' => $this->hub->id, 'sms' => ['customer', 'courier']]);
        $this->assertSame([['994503334455', "Kuryer.net: {$parcel->tracking_id} — Anbara qəbul edildi"]], $sms->sent);

        $sms->sent = [];
        $this->act($parcel, 'assign_delivery', ['delivery_man_id' => $this->courier->id, 'sms' => ['courier', 'merchant']]);
        $this->assertSame(['994502220000'], array_column($sms->sent, 0));

        $sms->sent = [];
        $this->act($parcel, 'out_for_delivery');
        $this->assertSame([], $sms->sent);
    }

    public function test_action_panel_requires_permission_and_applies_single_and_bulk_actions(): void
    {
        $parcel = $this->parcel();

        $this->actingAs(User::factory()->withPermissions(['parcel_read'])->create());
        Livewire::test(ParcelActionPanel::class)->call('openFor', $parcel->id)->assertForbidden();

        $this->actingAs($this->admin);
        Livewire::test(ParcelActionPanel::class)
            ->call('openFor', $parcel->id)->assertSet('action', 'assign_pickup')
            ->set('input.delivery_man_id', (string) $this->courier->id)
            ->call('submit')->assertHasNoErrors()->assertSet('open', false);
        $this->assertSame(ParcelStatus::PickupAssigned, $parcel->refresh()->status);

        Livewire::test(ParcelActionPanel::class)->call('openFor', $parcel->id)->call('undo');
        $this->assertSame(ParcelStatus::Pending, $parcel->refresh()->status);

        $other = $this->parcel();
        Livewire::test(ParcelActionPanel::class)
            ->call('openBulk', [])
            ->set('scan', strtolower($parcel->tracking_id))->call('addScan')
            ->set('scan', 'KN000000C0000000')->call('addScan')
            ->set('scan', $other->tracking_id)->call('addScan')
            ->assertSet('trackingIds', [$parcel->tracking_id, $other->tracking_id])
            ->set('action', 'received_warehouse')->set('input.hub_id', (string) $this->hub->id)
            ->call('submit')->assertSet('failed', [])->assertSet('open', false);
        $this->assertSame(2, Parcel::where('status', ParcelStatus::ReceivedWarehouse)->count());
    }
}
