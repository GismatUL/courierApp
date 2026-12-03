<?php

namespace App\Modules\Pricing\Services;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Pricing\Models\PriceExtra;
use App\Modules\Pricing\Models\PromoCode;
use App\Modules\Pricing\Models\VehicleTariff;
use Illuminate\Validation\ValidationException;

/**
 * Price of an on-demand delivery: base + distance + extra drop-offs + weight over the free kg + extras
 * + insurance above the included value, minus the scheduled-delivery discount, minus a promo code.
 * The server is the only place prices are calculated; the website shows what this returns.
 */
class QuoteService
{
    public function __construct(
        private readonly RoutePoints $points,
        private readonly DistanceProvider $distance,
        private readonly PricingRules $rules,
        private readonly PromoCodes $promos,
    ) {}

    /**
     * @param  array{vehicle: string, mode: string, stops: list<array{address: string, place_id?: ?string}>, weight: float|int|string,
     *     extras?: array<string, bool|int>, declared_value?: float|int|string|null, promo?: ?string}  $input
     * @return array{vehicle: string, distance_km: float, lines: list<array{code: string, label: string, amount: string}>,
     *     total: string, currency: string, promo: ?array{code: string, applied: bool, message: ?string}, promo_code: ?PromoCode, discount: float,
     *     points: list<RoutePoint>}
     */
    public function quote(array $input, ?ClientAccount $client = null): array
    {
        $tariff = VehicleTariff::query()->where('vehicle', $input['vehicle'])->where('status', true)->first();

        if ($tariff === null) {
            throw ValidationException::withMessages(['vehicle' => __('Bu nəqliyyat növü hazırda mövcud deyil.')]);
        }

        $weight = (float) $input['weight'];

        if ($weight > (float) $tariff->max_kg) {
            throw ValidationException::withMessages(['weight' => __(':vehicle üçün maksimum çəki :max kq-dır.', ['vehicle' => $tariff->vehicle->label(), 'max' => $this->num((float) $tariff->max_kg, 0)])]);
        }

        $points = $this->points->resolve($input['stops']);
        $km = $this->distance->kilometres($points);
        $dropOffs = count($input['stops']) - 1;
        $extras = $input['extras'] ?? [];
        $prices = PriceExtra::query()->where('status', true)->pluck('price', 'code')->map(fn ($p) => (float) $p);

        $lines = [];
        $add = function (string $code, string $label, float $amount) use (&$lines) {
            $lines[] = ['code' => $code, 'label' => $label, 'amount' => round($amount, 2)];
        };

        $add('base', __('Başlanğıc tarif'), (float) $tariff->base);
        $add('distance', __('Məsafə · :km km × :rate ₼', ['km' => $this->num($km, 1), 'rate' => $this->num((float) $tariff->per_km)]), $km * (float) $tariff->per_km);

        if ($dropOffs > 1) {
            $add('stops', __('Əlavə ünvanlar (:count)', ['count' => $dropOffs - 1]), ($dropOffs - 1) * (float) $tariff->per_stop);
        }

        if ($weight > (float) $tariff->free_kg) {
            $add('weight', __('Əlavə çəki'), ($weight - (float) $tariff->free_kg) * (float) $tariff->per_kg);
        }

        if (! empty($extras['door_to_door']) && $prices->has(PriceExtra::DOOR_TO_DOOR)) {
            $add(PriceExtra::DOOR_TO_DOOR, __('Qapıdan qapıya'), $prices[PriceExtra::DOOR_TO_DOOR]);
        }

        if (($loaders = (int) ($extras['loaders'] ?? 0)) > 0 && $prices->has(PriceExtra::LOADER)) {
            $add(PriceExtra::LOADER, __('Yükdaşıyanlar (:count)', ['count' => $loaders]), $loaders * $prices[PriceExtra::LOADER]);
        }

        if (! empty($extras['thermal_bag']) && $prices->has(PriceExtra::THERMAL_BAG)) {
            $add(PriceExtra::THERMAL_BAG, __('Termoçanta'), $prices[PriceExtra::THERMAL_BAG]);
        }

        // Recipient SMS is included unless staff give it a price.
        if (! empty($extras['sms']) && ($prices[PriceExtra::SMS] ?? 0) > 0) {
            $add(PriceExtra::SMS, __('Alıcıya SMS'), $prices[PriceExtra::SMS]);
        }

        $declared = (float) ($input['declared_value'] ?? 0);
        $included = $this->rules->insuranceIncludedValue();

        if ($declared > $included) {
            $rate = $this->rules->insuranceRatePercent();
            $add('insurance', __('Əlavə sığorta (:rate%)', ['rate' => $this->num($rate, 1)]), ($declared - $included) * $rate / 100);
        }

        $subtotal = array_sum(array_column($lines, 'amount'));

        if ($input['mode'] === 'scheduled' && ($pct = $this->rules->scheduledDiscountPercent()) > 0) {
            $discount = round($subtotal * $pct / 100, 2);
            $add('scheduled', __('Planlı çatdırılma endirimi'), -$discount);
            $subtotal -= $discount;
        }

        [$promo, $promoInfo, $promoDiscount] = $this->applyPromo($input['promo'] ?? null, $subtotal, $client);

        if ($promo !== null) {
            $add('promo', __('Promokod :code', ['code' => $promo->code]), -$promoDiscount);
            $subtotal -= $promoDiscount;
        }

        return [
            'vehicle' => $tariff->vehicle->value,
            'distance_km' => $km,
            'lines' => array_map(fn ($l) => [...$l, 'amount' => $this->money($l['amount'])], $lines),
            'total' => $this->money(max(0, round($subtotal, 2))),
            'currency' => 'AZN',
            'promo' => $promoInfo,
            // for the Orders module (not part of the API response)
            'promo_code' => $promo,
            'discount' => $promoDiscount,
            'points' => $points,
        ];
    }

    /** @return array{0: ?PromoCode, 1: ?array{code: string, applied: bool, message: ?string}, 2: float} */
    private function applyPromo(?string $code, float $subtotal, ?ClientAccount $client): array
    {
        if ($code === null || trim($code) === '') {
            return [null, null, 0.0];
        }

        [$promo, $error] = $this->promos->check($code, $subtotal, $client);
        $info = ['code' => mb_strtoupper(trim($code)), 'applied' => $promo !== null, 'message' => $error];

        return [$promo, $info, $promo ? $this->promos->discount($promo, $subtotal) : 0.0];
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    /** Azerbaijani number format of the labels: decimal comma. */
    private function num(float $value, int $decimals = 2): string
    {
        return number_format($value, $decimals, ',', ' ');
    }
}
