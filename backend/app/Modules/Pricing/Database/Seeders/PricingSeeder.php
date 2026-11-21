<?php

namespace App\Modules\Pricing\Database\Seeders;

use App\Modules\Pricing\Models\PriceExtra;
use App\Modules\Pricing\Models\VehicleTariff;
use Illuminate\Database\Seeder;

/**
 * Starting prices, taken from the frontend's former lib/pricing.ts (Figma 08 · Tariflər).
 * Idempotent: existing rows are left as staff edited them. Promo codes are not seeded.
 */
class PricingSeeder extends Seeder
{
    /** vehicle => [base, per_km, per_stop, per_wait_min, per_kg, max_kg] */
    private const TARIFFS = [
        'foot' => [2, 0.5, 1, 0.1, 0.2, 15],
        'moto' => [2.5, 0.6, 1.2, 0.12, 0.2, 30],
        'car' => [3, 0.8, 1.5, 0.15, 0.15, 200],
        'truck' => [15, 1.2, 3, 0.3, 0.1, 1500],
    ];

    /** code => [label, price] */
    private const EXTRAS = [
        PriceExtra::DOOR_TO_DOOR => ['Qapıdan qapıya', 1],
        PriceExtra::LOADER => ['Yükdaşıyan köməkçi (hər biri)', 8],
        PriceExtra::THERMAL_BAG => ['Termoçanta', 1.5],
        PriceExtra::SMS => ['Alıcıya SMS', 0],
    ];

    public function run(): void
    {
        $position = 0;

        foreach (self::TARIFFS as $vehicle => [$base, $perKm, $perStop, $perWait, $perKg, $maxKg]) {
            VehicleTariff::firstOrCreate(['vehicle' => $vehicle], [
                'base' => $base, 'per_km' => $perKm, 'per_stop' => $perStop, 'per_wait_min' => $perWait,
                'per_kg' => $perKg, 'free_kg' => 5, 'max_kg' => $maxKg, 'position' => ++$position,
            ]);
        }

        foreach (self::EXTRAS as $code => [$label, $price]) {
            PriceExtra::firstOrCreate(['code' => $code], ['label' => $label, 'price' => $price]);
        }
    }
}
