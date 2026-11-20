<?php

namespace Tests\Feature\Warehouse;

use App\Modules\Access\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Network\Livewire\Shelves;
use App\Modules\Network\Models\Shelf;
use App\Modules\Network\Models\Zone;
use App\Modules\Parcels\Enums\ParcelStatus;
use App\Modules\Parcels\Livewire\ParcelActionPanel;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Services\ParcelWorkflow;
use App\Modules\Warehouse\Livewire\Boxes;
use App\Modules\Warehouse\Livewire\PanelList;
use App\Modules\Warehouse\Livewire\Sorting;
use App\Modules\Warehouse\Livewire\Statistics;
use App\Modules\Warehouse\Livewire\Zoning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Parcels\CreatesParcels;
use Tests\TestCase;

class CourierPanelTest extends TestCase
{
    use CreatesParcels, RefreshDatabase;

    private ParcelWorkflow $workflow;

    private Courier $courier;

    private Shelf $box;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpParcels();
        $this->workflow = app(ParcelWorkflow::class);
        $this->courier = $this->courier();
        $this->box = Shelf::create(['name' => 'Yasamal A', 'code' => 'YA1', 'zone_id' => $this->zone->id, 'limit' => 2]);
    }

    private function inWarehouse(array $overrides = []): Parcel
    {
        $parcel = $this->parcel($overrides);
        $this->workflow->apply($parcel, 'received_warehouse', ['hub_id' => $this->hub->id], $this->admin->id);

        return $parcel->refresh();
    }

    private function refused(callable $callback): string
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return collect($e->errors())->flatten()->first();
        }
        $this->fail('Expected a validation error.');
    }

    public function test_pages_render_and_require_permission(): void
    {
        $urls = ['/admin/panel/parcels', '/admin/panel/assigned', '/admin/panel/delivered', '/admin/panel/returned', '/admin/panel/lost',
            '/admin/panel/warehouse', '/admin/panel/sorted', "/admin/panel-boxes?zone={$this->zone->id}", "/admin/panel-boxes/{$this->box->id}",
            '/admin/panel-zones', '/admin/panel-sorting', '/admin/panel-statistics', '/admin/courier-documents'];
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/panel/assigned')->assertSee('Kuryer (çatdırma) təyin edildi');
        $this->get('/admin/panel/parcels/export')->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->get('/admin/panel/unknown/export')->assertNotFound();

        $this->actingAs(User::factory()->withPermissions(['deliveryman_panel_read'])->create());
        $this->get('/admin/panel/warehouse')->assertOk()->assertDontSee('Çeşidləmə');
        foreach (['/admin/panel-sorting', '/admin/panel/sorted', '/admin/courier-documents', '/admin/panel/sorted/export'] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->actingAs(User::factory()->withPermissions([])->create());
        foreach (['/admin/panel/parcels', '/admin/panel-boxes', '/admin/panel/parcels/export', "/admin/panel-boxes/{$this->box->id}/export"] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_tabs_show_their_statuses_and_filter(): void
    {
        $pending = $this->parcel(['customer_name' => 'Aydan']);
        $stored = $this->inWarehouse(['customer_name' => 'Babək']);

        Livewire::test(PanelList::class, ['tab' => 'parcels'])->assertSee($pending->tracking_id)->assertDontSee($stored->tracking_id);
        Livewire::test(PanelList::class, ['tab' => 'warehouse'])->assertSee($stored->tracking_id)->assertDontSee($pending->tracking_id)
            ->set('search', 'Aydan')->assertDontSee($stored->tracking_id);
        Livewire::test(PanelList::class, ['tab' => 'warehouse'])->set('date', now('Asia/Baku')->addDay()->toDateString())->assertDontSee($stored->tracking_id);
        Livewire::test(PanelList::class, ['tab' => 'warehouse'])->set('status', (string) ParcelStatus::Pending->value)->assertSee($stored->tracking_id); // foreign status is ignored

        Livewire::test(PanelList::class, ['tab' => 'nope'])->assertNotFound();
    }

    public function test_warehouse_and_lost_tabs_scan_by_tracking_code(): void
    {
        $parcel = $this->parcel();

        Livewire::test(PanelList::class, ['tab' => 'warehouse'])
            ->set('scan', strtolower($parcel->tracking_id))->call('submitScan')->assertDispatched('scan-result', ok: true)
            ->set('scan', $parcel->tracking_id)->call('submitScan')->assertDispatched('scan-result', ok: false)
            ->set('scan', 'KN000000C0000000')->call('submitScan')->assertDispatched('scan-result', ok: false);
        $this->assertSame(ParcelStatus::ReceivedWarehouse, $parcel->refresh()->status);
        $this->assertSame($this->hub->id, $parcel->hub_id);

        Livewire::test(PanelList::class, ['tab' => 'lost'])->set('scan', $parcel->tracking_id)->call('submitScan');
        $this->assertSame(ParcelStatus::Lost, $parcel->refresh()->status);

        Livewire::test(PanelList::class, ['tab' => 'parcels'])->call('submitScan')->assertNotFound();
    }

    public function test_parcels_go_into_boxes_with_transfer_limit_and_zone_checks(): void
    {
        [$a, $b, $c] = [$this->inWarehouse(), $this->inWarehouse(), $this->inWarehouse()];
        $other = Shelf::create(['name' => 'Yasamal B', 'code' => 'YB1', 'zone_id' => $this->zone->id]);
        $foreignZone = Zone::create(['name' => '2-ci zona']);
        $foreignBox = Shelf::create(['name' => 'Xətai', 'code' => 'XT1', 'zone_id' => $foreignZone->id]);

        Livewire::test(Boxes::class)->set('shelfCode', 'ya1')->set('scan', $a->tracking_id)->call('accept')->assertDispatched('scan-result', ok: true);
        $this->assertSame($this->box->id, $a->refresh()->shelf_id);
        $this->assertSame('QUTULAMA TAMAMLANDI: Yasamal A', $a->events()->first()->note);

        $this->assertStringContainsString('Köçür', $this->refused(fn () => $this->workflow->shelve($a, $other, false, $this->admin->id)));
        $this->workflow->shelve($a, $other, true, $this->admin->id);
        $this->assertSame($other->id, $a->refresh()->shelf_id);

        $this->workflow->shelve($b, $this->box, false, $this->admin->id);
        $this->workflow->shelve($c, $this->box, false, $this->admin->id);
        $this->assertStringContainsString('doludur', $this->refused(fn () => $this->workflow->shelve($this->inWarehouse(), $this->box, false, $this->admin->id)));

        $this->assertStringContainsString('anbarda deyil', $this->refused(fn () => $this->workflow->shelve($this->parcel(), $other, false, $this->admin->id)));
        $this->assertTrue($this->workflow->shelve($this->inWarehouse(), $foreignBox, false, $this->admin->id)->meta['zone_mismatch']);

        $this->workflow->undo($a, $this->admin->id);
        $this->assertSame($this->box->id, $a->refresh()->shelf_id);

        Livewire::test(Shelves::class)->assertSee('Yasamal A')->call('confirmDelete', $this->box->id)->call('delete');
        $this->assertDatabaseHas('shelves', ['id' => $this->box->id]);

        $this->actingAs(User::factory()->withPermissions(['deliveryman_panel_read'])->create());
        Livewire::test(Boxes::class)->set('shelfCode', 'YB1')->set('scan', $b->tracking_id)->call('accept')->assertForbidden();
    }

    public function test_a_box_is_assigned_to_a_courier_and_only_its_own_parcels_move(): void
    {
        [$a, $b] = [$this->inWarehouse(), $this->inWarehouse()];
        $outsider = $this->inWarehouse();
        $this->workflow->shelve($a, $this->box, false, $this->admin->id);
        $this->workflow->shelve($b, $this->box, false, $this->admin->id);

        Livewire::test(Boxes::class)
            ->call('openAssign', $this->box->id)->assertSet('assignIds', [(string) $a->id, (string) $b->id])
            ->set('assignIds', [(string) $a->id, (string) $outsider->id])
            ->call('assign')->assertHasErrors('courierId')
            ->set('courierId', (string) $this->courier->id)
            ->call('assign')->assertHasNoErrors()->assertSet('assigning', false);

        $a->refresh();
        $this->assertSame(ParcelStatus::DeliverymanAssigned, $a->status);
        $this->assertNull($a->shelf_id);
        $this->assertSame($this->courier->id, $a->delivery_man_id);
        $this->assertSame(ParcelStatus::ReceivedWarehouse, $outsider->refresh()->status);
        $this->assertSame($this->box->id, $b->refresh()->shelf_id);

        $this->workflow->undo($a, $this->admin->id);
        $this->assertSame($this->box->id, $a->refresh()->shelf_id);

        $this->actingAs(User::factory()->withPermissions(['deliveryman_panel_read'])->create());
        Livewire::test(Boxes::class)->call('openAssign', $this->box->id)->assertForbidden();
    }

    public function test_zoning_single_and_bulk(): void
    {
        $zone2 = Zone::create(['name' => '2-ci zona']);
        $a = $this->inWarehouse();
        $b = $this->parcel();
        $this->workflow->shelve($a, $this->box, false, $this->admin->id);

        Livewire::test(Zoning::class)
            ->set('scan', $a->tracking_id)->call('zoneOne')->assertDispatched('scan-result', ok: false) // no zone chosen
            ->set('zoneId', (string) $zone2->id)->set('scan', $a->tracking_id)->call('zoneOne')->assertDispatched('scan-result', ok: true);
        $a->refresh();
        $this->assertSame($zone2->id, $a->zone_id);
        $this->assertNull($a->shelf_id); // the box belongs to the old zone
        $this->assertSame('5.00', $a->delivery_charge); // the price stays as agreed

        Livewire::test(Zoning::class)->set('selected', [(string) $b->id])->set('bulkZoneId', (string) $zone2->id)->call('zoneSelected')->assertHasNoErrors();
        $this->assertSame($zone2->id, $b->refresh()->zone_id);

        $this->workflow->apply($a, 'assign_delivery', ['delivery_man_id' => $this->courier->id], $this->admin->id);
        $this->assertStringContainsString('dəyişdirilə bilməz', $this->refused(fn () => $this->workflow->rezone($a, $this->zone, $this->admin->id)));
    }

    public function test_sorting_puts_the_parcel_into_the_first_box_of_its_zone_with_room(): void
    {
        Shelf::create(['name' => 'Yasamal 0', 'code' => 'YA0', 'zone_id' => $this->zone->id, 'limit' => 0]);
        Shelf::create(['name' => 'Passiv', 'code' => 'AA0', 'zone_id' => $this->zone->id, 'status' => false]);
        $parcel = $this->inWarehouse();

        Livewire::test(Sorting::class)
            ->set('scan', $parcel->tracking_id)->call('sort')
            ->assertSet('recent.0.shelf', 'Yasamal A')->assertSee('YA1')
            ->set('scan', $parcel->tracking_id)->call('sort')->assertSet('recent.0.ok', false);
        $this->assertSame($this->box->id, $parcel->refresh()->shelf_id);
        $this->assertTrue($parcel->events()->first()->meta['sorted']);

        $this->box->update(['limit' => 1]);
        $this->assertStringContainsString('boş yeri olan', $this->refused(fn () => $this->workflow->sort($this->inWarehouse(), $this->admin->id)));

        Livewire::test(PanelList::class, ['tab' => 'sorted'])->assertSee($parcel->tracking_id)->assertSee('Yasamal A');
    }

    public function test_courier_document_lists_the_parcels_handed_over_that_day(): void
    {
        [$a, $b, $c] = [$this->inWarehouse(), $this->inWarehouse(), $this->inWarehouse()];
        foreach ([$a, $b, $c] as $parcel) {
            $this->workflow->apply($parcel, 'assign_delivery', ['delivery_man_id' => $this->courier->id], $this->admin->id);
        }
        $this->workflow->undo($c, $this->admin->id);
        $day = now('Asia/Baku')->toDateString();

        $this->get('/admin/courier-documents')->assertOk()->assertSee('Nazim')->assertSee('Çap (2)');
        $this->get("/admin/courier-documents/{$this->courier->id}/{$day}")->assertOk()
            ->assertSeeInOrder([$a->tracking_id, $b->tracking_id])->assertDontSee($c->tracking_id)->assertSee('Signature');
        $this->get("/admin/courier-documents/{$this->courier->id}/2020-01-01")->assertNotFound();
        $this->get("/admin/courier-documents/{$this->courier->id}/yesterday")->assertNotFound();
    }

    public function test_panel_buttons_use_the_panel_permissions(): void
    {
        $parcel = $this->inWarehouse();
        $this->workflow->apply($parcel, 'assign_delivery', ['delivery_man_id' => $this->courier->id], $this->admin->id);
        $this->actingAs(User::factory()->withPermissions(['deliveryman_panel_read'])->create());

        Livewire::test(ParcelActionPanel::class)->call('openFor', $parcel->id)->assertForbidden();
        Livewire::test(ParcelActionPanel::class)->call('openFor', $parcel->id, 'return_to_courier')->assertForbidden();
        Livewire::test(ParcelActionPanel::class)->call('openFor', $parcel->id, 'assign_pickup')->assertNotFound();

        Livewire::test(ParcelActionPanel::class)
            ->call('openFor', $parcel->id, 'out_for_delivery')->assertSet('action', 'out_for_delivery')
            ->set('action', 'mark_lost')->call('submit')->assertHasNoErrors()
            ->call('undo')->assertForbidden();
        $this->assertSame(ParcelStatus::OutForDelivery, $parcel->refresh()->status);

        Livewire::test(ParcelActionPanel::class)
            ->call('openFor', $parcel->id, 'delivered')->set('input.cash_pay', '25')->call('submit')->assertHasNoErrors();
        $this->assertSame(ParcelStatus::Delivered, $parcel->refresh()->status);

        Livewire::test(Statistics::class)->assertSee($parcel->tracking_id)->assertSee('25.00');
    }
}
