<?php

namespace Tests\Feature\Parcels;

use App\Modules\Access\Database\Seeders\StaffSeeder;
use App\Modules\Access\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Services\CourierService;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Services\MerchantService;
use App\Modules\Network\Database\Seeders\NetworkSeeder;
use App\Modules\Network\Models\Hub;
use App\Modules\Network\Models\PackageType;
use App\Modules\Network\Models\Zone;
use App\Modules\Network\Models\ZoneTariff;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Services\ParcelService;

/** Shared fixtures: a hub, a zone with a 5.00 AZN regular "Zərf" tariff, a merchant and a super admin. */
trait CreatesParcels
{
    protected User $admin;

    protected Hub $hub;

    protected Zone $zone;

    protected PackageType $envelope;

    protected Merchant $merchant;

    protected function setUpParcels(): void
    {
        $this->seed([NetworkSeeder::class, StaffSeeder::class]);
        $this->admin = User::factory()->superAdmin()->create();
        $this->actingAs($this->admin);

        $this->hub = Hub::create(['name' => 'Bakı', 'address' => 'Nizami 1', 'latitude' => 40.4, 'longitude' => 49.8]);
        $this->zone = Zone::create(['name' => '1-ci zona', 'hub_id' => $this->hub->id]);
        $this->envelope = PackageType::where('name', 'Zərf')->firstOrFail();
        ZoneTariff::create(['zone_id' => $this->zone->id, 'package_type_id' => $this->envelope->id, 'tariff_type' => 'regular', 'price' => 5]);
        $this->merchant = $this->merchant();
    }

    protected function merchant(array $attributes = []): Merchant
    {
        return app(MerchantService::class)->save(null, $attributes + ['business_name' => 'AZERCELL', 'mobile' => '994501110000', 'opening_balance' => 0], [$this->hub->id]);
    }

    protected function courier(string $name = 'Nazim', bool $active = true): Courier
    {
        return app(CourierService::class)->save(
            null,
            ['name' => $name, 'email' => strtolower($name).uniqid().'@kuryer.test', 'mobile' => '994502220000', 'password' => 'courier-pass-1', 'status' => $active],
            ['hub_id' => $this->hub->id, 'type' => 'company', 'car_type' => 'car', 'min_delivery_parcel' => 0, 'opening_balance' => 0],
        );
    }

    /** @return array<string, mixed> valid ParcelService input */
    protected function parcelInput(array $overrides = []): array
    {
        return $overrides + [
            'merchant_id' => $this->merchant->id, 'customer_name' => 'Əli Məmmədov', 'customer_phone' => '994503334455',
            'customer_address' => 'Bakı, Nizami küç. 10', 'latitude' => 40.4093, 'longitude' => 49.8671,
            'zone_id' => $this->zone->id, 'package_type_id' => $this->envelope->id, 'tariff_type' => 'regular',
            'parcel_count' => 1, 'weight' => 0.3, 'cash_collection' => 20, 'created_date' => now()->toDateTimeString(),
            'priority' => 'normal', 'fragile_liquid' => false, 'has_round_trip' => false,
        ];
    }

    protected function parcel(array $overrides = []): Parcel
    {
        $service = app(ParcelService::class);

        return $service->save(null, $service->validate($this->parcelInput($overrides)), $this->admin->id);
    }
}
