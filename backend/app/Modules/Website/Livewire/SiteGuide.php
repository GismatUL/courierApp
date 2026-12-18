<?php

namespace App\Modules\Website\Livewire;

use App\Modules\Pricing\Models\PricingZone;
use App\Modules\Pricing\Services\PricingRules;
use App\Modules\Website\Enums\Vehicle;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Read-only guide for the website part of the admin: what to fill in on each page and where it shows on
 * kuryer.net, prices in most detail. The zone tariffs and order rules it shows are read live, so the
 * guide's "current values" never go stale.
 */
#[Title('Sayt təlimatı')]
class SiteGuide extends Component
{
    public function render()
    {
        return view('website::site-guide', [
            'vehicles' => Vehicle::cases(),
            'zones' => $this->zones(),
            'rules' => $this->rules(app(PricingRules::class)),
        ]);
    }

    /** Price zones, highest level first, each with its tariffs keyed by vehicle value. */
    private function zones(): array
    {
        if (! Schema::hasTable('pricing_zones') || ! Schema::hasTable('zone_vehicle_tariffs')) {
            return [];
        }

        return PricingZone::query()->with('tariffs')->orderByDesc('level')->orderBy('name')->get()
            ->map(fn (PricingZone $zone) => [
                'id' => $zone->id,
                'name' => $zone->name,
                'level' => $zone->level,
                'color' => $zone->color,
                'status' => $zone->status,
                'tariffs' => $zone->tariffs->keyBy(fn ($t) => $t->vehicle->value)->all(),
            ])->all();
    }

    /** @return array<string, array{0: string, 1: string}> key => [label, value] */
    private function rules(PricingRules $rules): array
    {
        try {
            $values = $rules->all();
        } catch (\Throwable) {
            $values = array_map(fn (array $r) => $r[1], PricingRules::RULES);
        }

        return array_map(fn (string $key) => [PricingRules::RULES[$key][0], $values[$key] ?? PricingRules::RULES[$key][1]],
            array_combine(array_keys(PricingRules::RULES), array_keys(PricingRules::RULES)));
    }
}
