<?php

namespace App\Modules\Pricing\Services;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Pricing\Models\PriceExtra;
use App\Modules\Pricing\Models\PricingZone;
use App\Modules\Pricing\Models\PromoCode;
use App\Modules\Pricing\Models\VehicleTariff;
use App\Modules\Pricing\Models\ZoneVehicleTariff;
use App\Modules\Website\Enums\Vehicle;
use Illuminate\Validation\ValidationException;

/**
 * Price of an on-demand delivery: base + distance (minus the km the base covers in a price zone) + extra drop-offs + weight over the free kg + extras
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
        private readonly ZoneResolver $zones,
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
        [$candidates, $points] = $this->tariffsAndPoints($input['vehicle'], $input['stops']);
        $weight = (float) $input['weight'];
        $km = $this->distance->kilometres($points);
        $dropOffs = count($input['stops']) - 1;
        [$tariff, $zone] = $this->mostExpensive($candidates, $km, $dropOffs, $weight);

        if ($weight > (float) $tariff->max_kg) {
            throw ValidationException::withMessages(['weight' => __(':vehicle üçün maksimum çəki :max kq-dır.', ['vehicle' => $tariff->vehicle->label(), 'max' => $this->num((float) $tariff->max_kg, 0)])]);
        }

        $extras = $input['extras'] ?? [];
        $prices = PriceExtra::query()->where('status', true)->pluck('price', 'code')->map(fn ($p) => (float) $p);

        $lines = [];
        $add = function (string $code, string $label, float $amount) use (&$lines) {
            $lines[] = ['code' => $code, 'label' => $label, 'amount' => round($amount, 2)];
        };

        $add('base', __('Başlanğıc tarif'), (float) $tariff->base);
        $included = (float) ($tariff->included_km ?? 0);

        if ($included > 0) {
            $billable = max(0, $km - $included);
            $add('distance', __('Məsafə · :km km × :rate ₼ (ilk :included km başlanğıc tarifə daxildir)', [
                'km' => $this->num($billable, 1), 'rate' => $this->num((float) $tariff->per_km), 'included' => $this->num($included, 0),
            ]), $billable * (float) $tariff->per_km);
        } else {
            $add('distance', __('Məsafə · :km km × :rate ₼', ['km' => $this->num($km, 1), 'rate' => $this->num((float) $tariff->per_km)]), $km * (float) $tariff->per_km);
        }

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
            // price zone that set the tariff; null while no zone is drawn (vehicle tariffs apply)
            'zone' => $zone ? ['id' => $zone->id, 'name' => $zone->name] : null,
            'distance_km' => $km,
            // the limit of the tariff that applied (a zone may allow less than the vehicle's general one)
            'max_kg' => (float) $tariff->max_kg,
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

    /**
     * The tariffs that may price the route. While no price zone is drawn, only the vehicle tariff (no map lookup needed).
     * Otherwise every stop must lie in an active zone that offers the vehicle: one tariff per zone, highest level first.
     *
     * @param  list<array{address: string, place_id?: ?string}>  $stops
     * @return array{0: non-empty-list<array{0: VehicleTariff|ZoneVehicleTariff, 1: ?PricingZone}>, 1: list<RoutePoint>}
     */
    private function tariffsAndPoints(string $vehicle, array $stops): array
    {
        if (! $this->zones->enabled()) {
            $tariff = VehicleTariff::query()->where('vehicle', $vehicle)->where('status', true)->first();

            if ($tariff === null) {
                throw ValidationException::withMessages(['vehicle' => __('Bu nəqliyyat növü hazırda mövcud deyil.')]);
            }

            return [[[$tariff, null]], $this->points->resolve($stops)];
        }

        $points = $this->points->resolve($stops);
        $zones = [];

        foreach ($points as $i => $point) {
            if (! $point->located()) {
                throw ValidationException::withMessages(["stops.{$i}.address" => __('Ünvan xəritədə tapılmadı. Ünvanı siyahıdan və ya xəritədən seçin.')]);
            }

            $found = $this->zones->at($point->lat, $point->lng);

            if ($found === null) {
                throw ValidationException::withMessages(["stops.{$i}.address" => __('Bu ünvana hələ çatdırılma xidməti göstərilmir.')]);
            }

            $zones[$found->id] = $found;
        }

        usort($zones, fn (PricingZone $a, PricingZone $b) => $b->level <=> $a->level);

        $candidates = array_map(function (PricingZone $zone) use ($vehicle) {
            $tariff = $zone->tariffs()->where('vehicle', $vehicle)->where('status', true)->first();

            if ($tariff === null) {
                throw ValidationException::withMessages(['vehicle' => __(':vehicle bu zonada (:zone) mövcud deyil.', [
                    'vehicle' => Vehicle::from($vehicle)->label(), 'zone' => $zone->name,
                ])]);
            }

            return [$tariff, $zone];
        }, $zones);

        return [$candidates, $points];
    }

    /**
     * A route through several zones is priced by the zone where this very route costs the most (base, distance,
     * extra stops and weight), whichever way it goes. When they cost the same, the first one: the highest level.
     *
     * @param  non-empty-list<array{0: VehicleTariff|ZoneVehicleTariff, 1: ?PricingZone}>  $candidates
     * @return array{0: VehicleTariff|ZoneVehicleTariff, 1: ?PricingZone}
     */
    private function mostExpensive(array $candidates, float $km, int $dropOffs, float $weight): array
    {
        $cost = fn (VehicleTariff|ZoneVehicleTariff $t) => round(
            (float) $t->base
            + max(0, $km - (float) ($t->included_km ?? 0)) * (float) $t->per_km
            + max(0, $dropOffs - 1) * (float) $t->per_stop
            + max(0, $weight - (float) $t->free_kg) * (float) $t->per_kg,
            2,
        );
        $best = $candidates[0];

        foreach ($candidates as $candidate) {
            if ($cost($candidate[0]) > $cost($best[0])) {
                $best = $candidate;
            }
        }

        return $best;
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
