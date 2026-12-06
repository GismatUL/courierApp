<?php

namespace Tests\Feature\Parcels;

use App\Modules\Network\Models\Hub;
use App\Modules\Parcels\Enums\ParcelStatus;
use App\Modules\Parcels\Livewire\ParcelActionPanel;
use App\Modules\Parcels\Livewire\Parcels;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Services\ParcelWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/** The parcel list matches the old system (sistem.kuryer.net): branch filter, bulk menu, row menus, undo, Change Location. */
class ParcelListLikeOldSystemTest extends TestCase
{
    use CreatesParcels, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpParcels();
    }

    public function test_list_shows_the_old_columns_menus_and_status_labels(): void
    {
        $parcel = $this->parcel();

        $this->get('/admin/parcels')->assertOk()
            ->assertSeeInOrder(['Fəaliyyətlər', 'Qaimə nömrəsi', 'Partnyor', 'Qəbul edənin məlumatı', 'Məbləğ', 'Status yeniləməsi', 'Zona', 'Status', 'Kuryer'])
            ->assertSee(['Kütləni Seçin', 'Yığma Təyin Et', 'Excel Table', 'Import Excel', 'Əlavə Et', 'Çap'])
            ->assertSee(['Paket Jurnalları', 'Etiket Çap Et', 'Bax', 'Redaktə et', 'Sil'])
            ->assertSee('Oxudulma: 0/1')
            ->assertSee('Change Location')
            ->assertSee('Toplu sifariş qəbul edildi'); // status 4 as the old system names it

        $this->assertSame('Kuryer Təyin Edildi', ParcelStatus::DeliverymanAssigned->label());
        $this->assertSame(ParcelStatus::Pending, ParcelStatus::filterOrder()[0]);
        $this->assertCount(count(ParcelStatus::cases()), ParcelStatus::filterOrder());
        $this->assertStringContainsString($parcel->tracking_id, $this->get('/admin/parcels')->getContent());
    }

    public function test_branch_filter(): void
    {
        $inBaku = $this->parcel();
        $other = $this->parcel();
        app(ParcelWorkflow::class)->apply($inBaku, 'received_warehouse', ['hub_id' => $this->hub->id], $this->admin->id);
        $ganja = Hub::create(['name' => 'Gəncə', 'address' => 'Gəncə', 'latitude' => 40.6, 'longitude' => 46.3]);

        Livewire::test(Parcels::class)
            ->set('hubId', (string) $this->hub->id)
            ->assertSee($inBaku->tracking_id)->assertDontSee($other->tracking_id)
            ->set('hubId', (string) $ganja->id)
            ->assertDontSee($inBaku->tracking_id);
    }

    public function test_bulk_menu_opens_the_dialog_with_the_action_and_selected_rows(): void
    {
        $a = $this->parcel();
        $b = $this->parcel();

        Livewire::test(Parcels::class)
            ->set('selected', [$a->id, $b->id])
            ->call('bulkAction', 'assign_pickup')
            ->assertDispatched('parcel-bulk', trackingIds: [$a->tracking_id, $b->tracking_id], action: 'assign_pickup');

        Livewire::test(ParcelActionPanel::class)
            ->call('openBulk', [$a->tracking_id], 'transfer_to_hub')
            ->assertSet('action', 'transfer_to_hub')
            ->call('openFor', $a->id, null, 'assign_pickup')
            ->assertSet('action', 'assign_pickup');

        Livewire::test(Parcels::class)->call('bulkAction', 'delivered')->assertNotFound();
    }

    public function test_status_menu_cancels_the_latest_event(): void
    {
        $parcel = $this->parcel();
        app(ParcelWorkflow::class)->apply($parcel, 'assign_pickup', ['delivery_man_id' => $this->courier()->id], $this->admin->id);

        Livewire::test(Parcels::class)
            ->assertSee('Yığma Təyin Edilmədi')
            ->call('undo', $parcel->id);

        $this->assertSame(ParcelStatus::Pending, $parcel->fresh()->status);
    }

    public function test_change_location_page_is_signed_and_saves_the_point(): void
    {
        $parcel = $this->parcel();
        auth()->logout();
        $url = URL::signedRoute('parcel.location', ['parcel' => $parcel->tracking_id]);

        $this->get("/v/{$parcel->tracking_id}")->assertForbidden(); // no signature
        $this->get($url)->assertOk()->assertSee('AZERCELL')->assertSee('Saxla');

        $this->post($url, ['address' => 'Nəsimi, Azadlıq 15', 'customer_note' => 'Giriş arxadan', 'lat' => 40.3790, 'long' => 49.8467])
            ->assertRedirect($url);

        $parcel->refresh();
        $this->assertSame(1, $parcel->map_status);
        $this->assertSame('Nəsimi, Azadlıq 15', $parcel->customer_address);
        $this->assertSame('Giriş arxadan', $parcel->customer_note);
        $this->assertSame('40.3790000', $parcel->latitude);
        $this->assertTrue($parcel->events()->where('action', 'address_confirmed')->exists());

        $this->post($url, ['address' => 'X', 'lat' => 55.75, 'long' => 37.61])->assertSessionHasErrors(['lat', 'long']); // outside Azerbaijan

        // staff can undo it from the list
        $this->actingAs($this->admin);
        app(ParcelWorkflow::class)->undo($parcel, $this->admin->id);
        $this->assertSame('Bakı, Nizami küç. 10', $parcel->fresh()->customer_address);
    }

    public function test_change_location_is_closed_after_delivery(): void
    {
        $parcel = $this->parcel();
        Parcel::whereKey($parcel->id)->update(['status' => ParcelStatus::Delivered->value]);
        $url = URL::signedRoute('parcel.location', ['parcel' => $parcel->tracking_id]);

        $this->get($url)->assertOk()->assertSee('ünvanı dəyişmək mümkün deyil');
        $this->post($url, ['address' => 'Y', 'lat' => 40.4, 'long' => 49.8])->assertForbidden();
    }
}
