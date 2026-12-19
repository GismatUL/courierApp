<?php

namespace Tests\Feature\Pricing;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use App\Modules\Pricing\Models\PriceExtra;
use App\Modules\Pricing\Models\PromoCode;
use App\Modules\Pricing\Models\PromoRedemption;
use App\Modules\Pricing\Models\VehicleTariff;
use App\Modules\Pricing\Services\PlaceholderDistance;
use App\Modules\Pricing\Services\PricingRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

/**
 * Expected numbers were produced by the frontend's former lib/pricing.ts (calcPrice / estimateKm) before
 * pricing moved to the server, so the API prices exactly as the website did.
 */
class QuoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
        $this->withHeader('Accept-Language', 'az');
    }

    /** A route whose placeholder legs are exactly these km (each 3–24: 3 + seed % 22). */
    private function route(int ...$legs): array
    {
        $stops = [['address' => 'A']];

        foreach ($legs as $km) {
            $this->assertTrue($km >= 3 && $km <= 24, "A placeholder leg is 3–24 km, not {$km}.");
            $previous = end($stops)['address'];
            $suffix = 0;
            // find an address whose leg from $previous is $km
            while (PlaceholderDistance::leg($previous, "B{$suffix}") !== (float) $km) {
                $suffix++;
            }
            $stops[] = ['address' => "B{$suffix}"];
        }

        return $stops;
    }

    private function quote(array $body): array
    {
        return $this->postJson('/api/v1/quote', $body)->assertOk()->json('data');
    }

    private function amounts(array $quote): array
    {
        return array_map(fn ($l) => [$l['label'], $l['amount']], $quote['lines']);
    }

    public function test_placeholder_distance_matches_the_frontend_formula(): void
    {
        $this->assertSame(14.0, PlaceholderDistance::leg('Nizami küç. 203', 'Ağ Şəhər'));
        $this->assertSame(21.0, PlaceholderDistance::leg('Bakı, Şəki', 'Gəncə'));
        $this->assertSame(0.0, PlaceholderDistance::leg('Nizami küç. 203', ''));
    }

    public function test_calculator_car_trip(): void
    {
        $quote = $this->quote(['vehicle' => 'car', 'mode' => 'fast', 'stops' => [['address' => 'Nizami küç. 203'], ['address' => 'Ağ Şəhər']], 'weight' => 1]);

        $this->assertSame(14, (int) $quote['distance_km']);
        $this->assertSame([['Başlanğıc tarif', '3.00'], ['Məsafə · 14,0 km × 0,80 ₼', '11.20']], $this->amounts($quote));
        $this->assertSame('14.20', $quote['total']);
        $this->assertSame('AZN', $quote['currency']);
    }

    public function test_scheduled_truck_with_every_extra(): void
    {
        $quote = $this->quote([
            'vehicle' => 'truck', 'mode' => 'scheduled', 'stops' => $this->route(5, 6, 6), 'weight' => 250,
            'extras' => ['door_to_door' => true, 'loaders' => 2, 'thermal_bag' => true, 'sms' => true], 'declared_value' => 600,
        ]);

        $this->assertSame([
            ['Başlanğıc tarif', '15.00'],
            ['Məsafə · 17,0 km × 1,20 ₼', '20.40'],
            ['Əlavə ünvanlar (2)', '6.00'],
            ['Əlavə çəki', '24.50'],
            ['Qapıdan qapıya', '1.00'],
            ['Yükdaşıyanlar (2)', '16.00'],
            ['Termoçanta', '1.50'],
            ['Əlavə sığorta (0,5%)', '2.50'],
            ['Planlı çatdırılma endirimi', '-13.04'],
        ], $this->amounts($quote));
        $this->assertSame('73.86', $quote['total']);
    }

    public function test_moto_over_the_free_weight(): void
    {
        $quote = $this->quote([
            'vehicle' => 'moto', 'mode' => 'fast', 'stops' => $this->route(9), 'weight' => 12,
            'extras' => ['door_to_door' => true, 'sms' => true], 'declared_value' => 100,
        ]);

        $this->assertSame([['Başlanğıc tarif', '2.50'], ['Məsafə · 9,0 km × 0,60 ₼', '5.40'], ['Əlavə çəki', '1.40'], ['Qapıdan qapıya', '1.00']], $this->amounts($quote));
        $this->assertSame('10.30', $quote['total']);
    }

    public function test_percent_promo_after_the_other_lines(): void
    {
        PromoCode::create(['code' => 'yay40', 'type' => 'percent', 'value' => 40]);

        // Frontend fixture was 4 km in one route; placeholder legs are ≥ 3 km, so two 3 km legs: 2 + 3 + 1 = 6, −40% = 3,60.
        $quote = $this->quote(['vehicle' => 'foot', 'mode' => 'fast', 'stops' => $this->route(3, 3), 'weight' => 5, 'promo' => ' Yay40 ']);

        $this->assertSame([['Başlanğıc tarif', '2.00'], ['Məsafə · 6,0 km × 0,50 ₼', '3.00'], ['Əlavə ünvanlar (1)', '1.00'], ['Promokod YAY40', '-2.40']], $this->amounts($quote));
        $this->assertSame('3.60', $quote['total']);
        $this->assertSame(['code' => 'YAY40', 'applied' => true, 'message' => null], $quote['promo']);
    }

    public function test_fixed_promo_never_makes_the_total_negative(): void
    {
        PromoCode::create(['code' => 'BIG', 'type' => 'fixed', 'value' => 50]);

        $quote = $this->quote(['vehicle' => 'foot', 'mode' => 'fast', 'stops' => $this->route(4), 'weight' => 1, 'promo' => 'big']);

        $this->assertSame('-4.00', Arr::last($quote['lines'])['amount']);
        $this->assertSame('0.00', $quote['total']);
    }

    public function test_promo_that_does_not_apply_is_reported_not_failed(): void
    {
        PromoCode::create(['code' => 'OLD', 'type' => 'percent', 'value' => 10, 'ends_at' => now()->subDay()]);
        PromoCode::create(['code' => 'SOON', 'type' => 'percent', 'value' => 10, 'starts_at' => now()->addDay()]);
        PromoCode::create(['code' => 'OFF', 'type' => 'percent', 'value' => 10, 'status' => false]);
        PromoCode::create(['code' => 'FULL', 'type' => 'percent', 'value' => 10, 'max_uses' => 1])->forceFill(['used_count' => 1])->save();
        PromoCode::create(['code' => 'MIN', 'type' => 'percent', 'value' => 10, 'min_subtotal' => 50]);
        $body = ['vehicle' => 'car', 'mode' => 'fast', 'stops' => $this->route(10), 'weight' => 1];
        $plain = $this->quote($body)['total'];

        foreach (['NOPE' => 'Promokod etibarsızdır və ya müddəti bitib.', 'OLD' => 'Promokod etibarsızdır və ya müddəti bitib.',
            'SOON' => 'Promokod etibarsızdır və ya müddəti bitib.', 'OFF' => 'Promokod etibarsızdır və ya müddəti bitib.',
            'FULL' => 'Promokodun istifadə limiti dolub.', 'MIN' => 'Promokod 50,00 ₼-dən baha sifarişlərə şamil olunur.'] as $code => $message) {
            $quote = $this->quote([...$body, 'promo' => $code]);
            $this->assertSame(['code' => $code, 'applied' => false, 'message' => $message], $quote['promo'], $code);
            $this->assertSame($plain, $quote['total'], $code);
        }
    }

    public function test_per_client_limit_counts_the_signed_in_clients_redemptions(): void
    {
        $promo = PromoCode::create(['code' => 'ONCE', 'type' => 'percent', 'value' => 10, 'max_uses_per_client' => 1]);
        $client = ClientAccount::create(['phone' => '+994501234567']);
        PromoRedemption::create(['promo_code_id' => $promo->id, 'client_account_id' => $client->id, 'discount' => 1]);
        $body = ['vehicle' => 'car', 'mode' => 'fast', 'stops' => $this->route(10), 'weight' => 1, 'promo' => 'ONCE'];

        $this->assertTrue($this->quote($body)['promo']['applied']); // a guest is not limited per client

        $this->actingAs($client, 'client')->withHeader('Origin', 'http://localhost:3000');
        $this->assertSame('Bu promokoddan artıq istifadə etmisiniz.', $this->quote($body)['promo']['message']);
    }

    public function test_admin_changes_apply_at_once(): void
    {
        VehicleTariff::where('vehicle', 'car')->update(['base' => 4, 'per_km' => 1]);
        PriceExtra::where('code', PriceExtra::SMS)->update(['price' => 0.3]);
        app(PricingRules::class)->save(['pricing_scheduled_discount_pct' => 10]);

        $quote = $this->quote(['vehicle' => 'car', 'mode' => 'scheduled', 'stops' => $this->route(10), 'weight' => 1, 'extras' => ['sms' => true]]);

        $this->assertSame([['Başlanğıc tarif', '4.00'], ['Məsafə · 10,0 km × 1,00 ₼', '10.00'], ['Alıcıya SMS', '0.30'], ['Planlı çatdırılma endirimi', '-1.43']], $this->amounts($quote));
        $this->assertSame('12.87', $quote['total']);
    }

    public function test_inactive_extras_and_vehicles(): void
    {
        PriceExtra::where('code', PriceExtra::THERMAL_BAG)->update(['status' => false]);
        $quote = $this->quote(['vehicle' => 'car', 'mode' => 'fast', 'stops' => $this->route(10), 'weight' => 1, 'extras' => ['thermal_bag' => true]]);
        $this->assertNotContains('thermal_bag', array_column($quote['lines'], 'code'));

        VehicleTariff::where('vehicle', 'truck')->update(['status' => false]);
        $this->postJson('/api/v1/quote', ['vehicle' => 'truck', 'mode' => 'fast', 'stops' => $this->route(10), 'weight' => 1])
            ->assertJsonPath('errors.vehicle.0', 'Bu nəqliyyat növü hazırda mövcud deyil.');
    }

    public function test_validation(): void
    {
        $this->postJson('/api/v1/quote', ['vehicle' => 'moto', 'mode' => 'fast', 'stops' => $this->route(5), 'weight' => 31])
            ->assertJsonPath('errors.weight.0', 'Moto üçün maksimum çəki 30 kq-dır.');

        $this->postJson('/api/v1/quote', ['vehicle' => 'plane', 'mode' => 'soon', 'stops' => [['address' => 'A']], 'weight' => -1, 'extras' => ['free_money' => true]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vehicle', 'mode', 'stops', 'weight', 'extras']);
    }

    public function test_tariffs_endpoint(): void
    {
        VehicleTariff::where('vehicle', 'foot')->update(['status' => false]);

        $data = $this->getJson('/api/v1/tariffs')->assertOk()->json('data');

        $this->assertSame(['moto', 'car', 'truck'], array_column($data['vehicles'], 'vehicle'));
        $this->assertSame(['vehicle' => 'car', 'label' => 'Avtomobil', 'base' => '3.00', 'per_km' => '0.80', 'per_stop' => '1.50', 'per_wait_min' => '0.15', 'per_kg' => '0.15', 'free_kg' => '5.00', 'max_kg' => '200.00'], $data['vehicles'][1]);
        $this->assertSame(['door_to_door', 'loader', 'thermal_bag', 'sms'], array_column($data['extras'], 'code'));
        $this->assertEquals(15, $data['rules']['scheduled_discount_pct']);
        $this->assertSame('100.00', $data['rules']['insurance_included_value']);
    }

    public function test_the_quote_says_which_weight_limit_applied(): void
    {
        $quote = $this->quote(['vehicle' => 'moto', 'mode' => 'fast', 'stops' => $this->route(5), 'weight' => 2]);

        $this->assertEquals(30, $quote['max_kg']);
    }

    public function test_loaders_only_with_a_car_or_a_truck(): void
    {
        foreach (['foot', 'moto'] as $vehicle) {
            $this->postJson('/api/v1/quote', ['vehicle' => $vehicle, 'mode' => 'fast', 'stops' => $this->route(5), 'weight' => 2, 'extras' => ['loaders' => 1]])
                ->assertUnprocessable()
                ->assertJsonPath('errors', ['extras.loaders' => ['Yükdaşıyan köməkçi yalnız avtomobil və yük maşını ilə mümkündür.']]);
        }

        $this->quote(['vehicle' => 'car', 'mode' => 'fast', 'stops' => $this->route(5), 'weight' => 2, 'extras' => ['loaders' => 1]]);
    }

    public function test_a_drop_off_cannot_be_the_pickup_address(): void
    {
        $this->postJson('/api/v1/quote', ['vehicle' => 'moto', 'mode' => 'fast', 'weight' => 2, 'stops' => [
            ['address' => 'Nizami küçəsi 10, Bakı'], ['address' => 'B1'], ['address' => ' nizami küçəsi  10 bakı '],
        ]])->assertUnprocessable()
            ->assertJsonPath('errors', ['stops.2.address' => ['Çatdırılma ünvanı götürülmə ünvanı ilə eyni ola bilməz.']]);
    }

    public function test_weight_must_be_positive_and_messages_are_in_azerbaijani(): void
    {
        $this->postJson('/api/v1/quote', ['vehicle' => 'moto', 'mode' => 'fast', 'stops' => [['address' => 'A']], 'weight' => 0])
            ->assertUnprocessable()
            ->assertJsonPath('errors.weight.0', 'Çəki 0-dan böyük olmalıdır.')
            ->assertJsonPath('errors.stops.0', 'Götürülmə və ən azı bir çatdırılma ünvanı lazımdır.');
    }
}
