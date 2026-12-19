<?php

namespace Tests\Feature\Parcels;

use App\Modules\Access\Models\User;
use App\Modules\Merchants\Models\MerchantDeliveryCharge;
use App\Modules\Merchants\Models\MerchantShop;
use App\Modules\Merchants\Services\MerchantService;
use App\Modules\Parcels\Enums\ParcelStatus;
use App\Modules\Parcels\Livewire\ImportParcels;
use App\Modules\Parcels\Livewire\ParcelEditor;
use App\Modules\Parcels\Livewire\Parcels;
use App\Modules\Parcels\Models\Customer;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Services\ParcelService;
use App\Modules\Parcels\Services\ParcelWorkflow;
use App\Modules\Parcels\Services\Pricing;
use App\Shared\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ParcelsTest extends TestCase
{
    use CreatesParcels, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpParcels();
    }

    public function test_pages_render_and_require_permission(): void
    {
        $parcel = $this->parcel();

        foreach (['/admin/parcels', '/admin/parcels/create', '/admin/parcels/import', "/admin/parcels/{$parcel->id}", "/admin/parcels/{$parcel->id}/edit"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/parcels')->assertSee($parcel->tracking_id);
        $this->assertContains('parcel_status_update', Permissions::all());

        $this->actingAs(User::factory()->withPermissions(['parcel_read'])->create());
        $this->get('/admin/parcels')->assertOk();
        $this->get("/admin/parcels/{$parcel->id}")->assertOk();
        foreach (['/admin/parcels/create', '/admin/parcels/import', "/admin/parcels/{$parcel->id}/edit", '/admin/parcels/import/template'] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->actingAs(User::factory()->withPermissions([])->create());
        $this->get('/admin/parcels')->assertForbidden();
        $this->get("/admin/parcels/{$parcel->id}")->assertForbidden();
        $this->get('/admin/parcels/export')->assertForbidden();
    }

    public function test_editor_creates_a_priced_pending_parcel_with_tracking_code_invoice_log_and_customer(): void
    {
        Livewire::test(ParcelEditor::class)
            ->set('data.merchant_id', (string) $this->merchant->id)
            ->set('data.customer_name', 'Əli Məmmədov')->set('data.customer_phone', '994503334455')
            ->set('data.customer_address', 'Bakı, Nizami küç. 10')->set('data.latitude', '40.4093')->set('data.longitude', '49.8671')
            ->set('data.zone_id', (string) $this->zone->id)->set('data.package_type_id', (string) $this->envelope->id)
            ->set('data.parcel_count', '2')->set('data.weight', '0.3')->set('data.cash_collection', '20')
            ->assertSee('30.00')
            ->call('save')->assertHasNoErrors()->assertRedirect(route('admin.parcels.show', Parcel::firstOrFail()));

        $parcel = Parcel::with('events')->firstOrFail();
        $this->assertSame(ParcelStatus::Pending, $parcel->status);
        $this->assertSame('5.00', $parcel->delivery_charge);
        $this->assertSame('30.00', $parcel->total); // 20 COD + 2 × 5.00
        $this->assertMatchesRegularExpression('/^KN\d{6}C\d{7}$/', $parcel->tracking_id);
        $this->assertSame($this->admin->id, $parcel->created_by);
        $this->assertSame(['create'], $parcel->events->pluck('action')->all());
        $this->assertSame($parcel->customer_id, Customer::where('phone', '994503334455')->value('id'));

        $next = $this->parcel();
        $this->assertSame($parcel->invoice_no + 1, $next->invoice_no);
        $this->assertNotSame($parcel->tracking_id, $next->tracking_id);
        $this->assertSame(1, Customer::count());
    }

    public function test_merchant_tariff_takes_precedence_over_the_zone_tariff(): void
    {
        $pricing = app(Pricing::class);
        $this->assertSame(['price' => '5.00', 'source' => 'zone'], array_intersect_key($pricing->quote($this->merchant->id, $this->zone->id, $this->envelope->id, 'regular'), ['price' => 1, 'source' => 1]));

        MerchantDeliveryCharge::create(['merchant_id' => $this->merchant->id, 'zone_id' => $this->zone->id, 'package_type_id' => $this->envelope->id, 'tariff_type' => 'regular', 'price' => 3.5]);
        $this->assertSame('merchant', $pricing->quote($this->merchant->id, $this->zone->id, $this->envelope->id, 'regular')['source']);
        $this->assertSame('3.50', $this->parcel()->delivery_charge);

        $this->assertSame('5.00', $pricing->quote($this->merchant(['business_name' => 'Bravo'])->id, $this->zone->id, $this->envelope->id, 'regular')['price']);
        $this->assertNull($pricing->quote($this->merchant->id, $this->zone->id, $this->envelope->id, 'express'));
    }

    public function test_validation_refuses_missing_tariff_weight_out_of_range_and_a_foreign_shop(): void
    {
        $service = app(ParcelService::class);
        $other = $this->merchant(['business_name' => 'Bravo']);
        $foreignShop = MerchantShop::create(['merchant_id' => $other->id, 'name' => 'Bravo Gənclik', 'address' => 'Gənclik', 'latitude' => 40.4, 'longitude' => 49.8]);

        $cases = [
            'tariff_type' => ['tariff_type' => 'express'],
            'weight' => ['weight' => 3],
            'merchant_shop_id' => ['merchant_shop_id' => $foreignShop->id],
            'customer_phone' => ['customer_phone' => 'abc'],
            'merchant_id' => ['merchant_id' => 999999],
        ];

        foreach ($cases as $field => $overrides) {
            try {
                $service->validate($this->parcelInput($overrides));
                $this->fail("{$field} should be refused");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($field, $e->errors(), $field);
            }
        }

        Livewire::test(ParcelEditor::class)->call('save')
            ->assertHasErrors(['data.merchant_id', 'data.customer_name', 'data.customer_address', 'data.latitude', 'data.zone_id', 'data.package_type_id', 'data.weight']);
        $this->assertSame(0, Parcel::count());
    }

    public function test_only_pending_parcels_can_be_edited_or_deleted(): void
    {
        $parcel = $this->parcel();

        Livewire::test(ParcelEditor::class, ['parcel' => $parcel])
            ->assertSet('data.customer_name', 'Əli Məmmədov')
            ->set('data.customer_name', 'Vüsal Həsənov')->set('data.parcel_count', '3')
            ->call('save')->assertHasNoErrors();
        $parcel->refresh();
        $this->assertSame('Vüsal Həsənov', $parcel->customer_name);
        $this->assertSame('35.00', $parcel->total);

        app(ParcelWorkflow::class)->apply($parcel, 'received_warehouse', ['hub_id' => $this->hub->id], $this->admin->id);

        $this->get("/admin/parcels/{$parcel->id}/edit")->assertForbidden();
        $service = app(ParcelService::class);
        $this->assertThrows(fn () => $service->save($parcel->refresh(), $service->validate($this->parcelInput()), $this->admin->id), ValidationException::class);

        Livewire::test(Parcels::class)->call('confirmDelete', $parcel->id)->call('delete');
        $this->assertDatabaseHas('parcels', ['id' => $parcel->id]);

        $pending = $this->parcel();
        Livewire::test(Parcels::class)->call('confirmDelete', $pending->id)->call('delete');
        $this->assertDatabaseMissing('parcels', ['id' => $pending->id]);
    }

    public function test_list_filters(): void
    {
        $courier = $this->courier();
        $other = $this->merchant(['business_name' => 'Bravo']);
        $a = $this->parcel(['customer_name' => 'Aydan', 'customer_address' => 'Yasamal r.']);
        $b = $this->parcel(['customer_name' => 'Babək', 'merchant_id' => $other->id, 'merchant_invoice_no' => 'INV-77']);
        app(ParcelWorkflow::class)->apply($b, 'assign_pickup', ['delivery_man_id' => $courier->id], $this->admin->id);

        $see = fn (array $filters, Parcel $yes, Parcel $no) => Livewire::withQueryParams($filters)->test(Parcels::class)
            ->assertSee($yes->tracking_id)->assertDontSee($no->tracking_id);

        $see(['q' => 'Aydan'], $a, $b);
        $see(['q' => substr($b->tracking_id, -5)], $b, $a);
        $see(['status' => (string) ParcelStatus::PickupAssigned->value], $b, $a);
        $see(['merchant' => (string) $other->id], $b, $a);
        $see(['courier' => (string) $courier->id], $b, $a);
        $see(['invoice' => 'INV-7'], $b, $a);
        $see(['invoice' => (string) $a->invoice_no], $a, $b);
        $see(['address' => 'yasamal'], $a, $b);
        Livewire::withQueryParams(['dateFrom' => now()->addDay()->toDateString()])->test(Parcels::class)
            ->assertDontSee($a->tracking_id)->assertDontSee($b->tracking_id);
    }

    public function test_labels_export_and_import_template(): void
    {
        $parcel = $this->parcel();

        $this->get('/admin/parcels/labels?ids='.$parcel->id)->assertOk()->assertSee($parcel->tracking_id)->assertSee('<svg', false);
        $this->get('/admin/parcels/labels')->assertNotFound();

        foreach (['/admin/parcels/export?q='.$parcel->tracking_id, '/admin/parcels/import/template'] as $url) {
            $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $this->assertStringStartsWith('PK', $response->streamedContent()); // a real .xlsx (zip), not an HTML page (spec §13.3)
        }
    }

    public function test_import_creates_every_row_or_nothing(): void
    {
        $headers = array_values(ImportParcels::COLUMNS);
        $good = ['Əli Məmmədov', '994501234567', 'Bakı, Nizami 10', '40.4093', '49.8671', '1-ci zona', 'Zərf', 'Regular', '1', '0.3', '25', 'INV-1', ''];
        $bad = ['Vüsal', '', 'Bakı', '40.4', '49.8', 'Naməlum zona', 'Zərf', 'Regular', '1', '0.3', '', '', ''];

        Livewire::test(ImportParcels::class)
            ->set('merchantId', (string) $this->merchant->id)
            ->set('file', $this->xlsx($headers, [$good, $bad]))
            ->call('import')
            ->assertSet('imported', null)
            ->assertSet('rowErrors', fn ($errors) => array_keys($errors) === [3]);
        $this->assertSame(0, Parcel::count());

        Livewire::test(ImportParcels::class)
            ->set('merchantId', (string) $this->merchant->id)
            ->set('file', $this->xlsx($headers, [$good, $good]))
            ->call('import')
            ->assertHasNoErrors()->assertSet('imported', 2);
        $this->assertSame(2, Parcel::where('merchant_id', $this->merchant->id)->where('total', 30)->count());

        Livewire::test(ImportParcels::class)
            ->set('merchantId', (string) $this->merchant->id)
            ->set('file', $this->xlsx($headers, []))
            ->call('import')->assertHasErrors('file');
    }

    /** @param list<list<string>> $rows */
    private function xlsx(array $headers, array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers));
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return UploadedFile::fake()->createWithContent('paketler.xlsx', file_get_contents($path));
    }

    public function test_editor_explains_an_empty_shop_list(): void
    {
        Livewire::test(ParcelEditor::class)
            ->assertSee('Əvvəlcə partnyoru seçin.')
            ->set('data.merchant_id', (string) $this->merchant->id)
            ->assertSee('Bu partnyorun aktiv filialı yoxdur')
            ->assertDontSee('Əvvəlcə partnyoru seçin.');

        app(MerchantService::class)->saveShop($this->merchant, null, ['name' => 'Gənclik filialı', 'contact_no' => '994501110001', 'address' => 'Bakı, Gənclik', 'latitude' => 40.4006, 'longitude' => 49.8516, 'status' => true]);

        Livewire::test(ParcelEditor::class)
            ->set('data.merchant_id', (string) $this->merchant->id)
            ->assertSee('Gənclik filialı')
            ->assertDontSee('Bu partnyorun aktiv filialı yoxdur');
    }
}
