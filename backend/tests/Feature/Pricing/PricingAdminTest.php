<?php

namespace Tests\Feature\Pricing;

use App\Modules\Access\Models\User;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use App\Modules\Pricing\Livewire\PromoCodes;
use App\Modules\Pricing\Livewire\Tariffs;
use App\Modules\Pricing\Models\PriceExtra;
use App\Modules\Pricing\Models\PromoCode;
use App\Modules\Pricing\Models\PromoRedemption;
use App\Modules\Pricing\Models\VehicleTariff;
use App\Modules\Pricing\Services\PricingRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PricingAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
    }

    public static function pages(): array
    {
        return [['/admin/tariffs', 'pricing_read'], ['/admin/promo-codes', 'promo_code_read']];
    }

    #[DataProvider('pages')]
    public function test_pages_need_their_read_permission(string $url, string $permission): void
    {
        $this->get($url)->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->withPermissions(['hub_read'])->create());
        $this->get($url)->assertForbidden();

        $this->actingAs(User::factory()->withPermissions([$permission])->create());
        $this->get($url)->assertOk();
    }

    public function test_staff_edit_tariffs_extras_and_rules(): void
    {
        $this->actingAs(User::factory()->withPermissions(['pricing_read', 'pricing_update'])->create());
        $car = VehicleTariff::where('vehicle', 'car')->first();
        $loader = PriceExtra::where('code', PriceExtra::LOADER)->first();

        Livewire::test(Tariffs::class)
            ->call('editTariff', $car->id)
            ->assertSet('tariff.per_km', '0.80')
            ->set('tariff.per_km', '0.95')
            ->set('tariff.max_kg', '3')
            ->call('saveTariff')
            ->assertHasErrors(['tariff.max_kg' => 'gte'])
            ->set('tariff.max_kg', '250')
            ->call('saveTariff')
            ->assertHasNoErrors()
            ->call('editExtra', $loader->id)
            ->set('extra.price', '9.5')
            ->call('saveExtra')
            ->assertHasNoErrors()
            ->set('settings.pricing_scheduled_discount_pct', '120')
            ->call('saveRules')
            ->assertHasErrors('settings.pricing_scheduled_discount_pct')
            ->set('settings.pricing_scheduled_discount_pct', '12.5')
            ->set('settings.pricing_road_factor', '0.5')
            ->call('saveRules')
            ->assertHasErrors('settings.pricing_road_factor')
            ->set('settings.pricing_road_factor', '1.45')
            ->call('saveRules')
            ->assertHasNoErrors();

        $this->assertSame(1.45, app(PricingRules::class)->roadFactor());

        $this->assertSame('0.95', $car->fresh()->per_km);
        $this->assertSame('250.00', $car->fresh()->max_kg);
        $this->assertSame('9.50', $loader->fresh()->price);
        $this->assertSame(12.5, app(PricingRules::class)->scheduledDiscountPercent());
    }

    public function test_reading_staff_cannot_change_prices(): void
    {
        $this->actingAs(User::factory()->withPermissions(['pricing_read'])->create());
        $car = VehicleTariff::where('vehicle', 'car')->first();

        Livewire::test(Tariffs::class)->call('editTariff', $car->id)->assertForbidden();
        Livewire::test(Tariffs::class)->set('settings.pricing_scheduled_discount_pct', '50')->call('saveRules')->assertForbidden();
        $this->assertSame(15.0, app(PricingRules::class)->scheduledDiscountPercent());
    }

    public function test_promo_code_crud(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(PromoCodes::class)
            ->call('create')
            ->set('form.code', 'yay 40')
            ->set('form.type', 'percent')
            ->set('form.value', '140')
            ->call('save')
            ->assertHasErrors(['form.code' => 'regex', 'form.value' => 'max'])
            ->set('form.code', ' yay40 ')
            ->set('form.value', '40')
            ->set('form.starts_at', '2026-12-01T00:00')
            ->set('form.ends_at', '2026-11-30T00:00')
            ->call('save')
            ->assertHasErrors(['form.ends_at' => 'after'])
            ->set('form.ends_at', '2026-12-31T23:59')
            ->call('save')
            ->assertHasNoErrors();

        $promo = PromoCode::sole();
        $this->assertSame('YAY40', $promo->code);
        $this->assertSame('2026-11-30 20:00:00', $promo->starts_at->utc()->format('Y-m-d H:i:s')); // entered in Baku time (UTC+4)

        Livewire::test(PromoCodes::class)->call('create')->set('form.code', 'Yay40')->set('form.value', '5')->call('save')->assertHasErrors(['form.code' => 'unique']);
    }

    public function test_used_promo_codes_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $used = PromoCode::create(['code' => 'USED', 'type' => 'fixed', 'value' => 1]);
        PromoRedemption::create(['promo_code_id' => $used->id, 'discount' => 1]);
        $fresh = PromoCode::create(['code' => 'FRESH', 'type' => 'fixed', 'value' => 1]);

        Livewire::test(PromoCodes::class)->call('confirmDelete', $used->id)->call('delete');
        Livewire::test(PromoCodes::class)->call('confirmDelete', $fresh->id)->call('delete');

        $this->assertModelExists($used);
        $this->assertModelMissing($fresh);
    }
}
