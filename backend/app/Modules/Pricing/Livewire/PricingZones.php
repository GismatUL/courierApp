<?php

namespace App\Modules\Pricing\Livewire;

use App\Modules\Pricing\Models\PricingZone;
use App\Shared\Livewire\Concerns\ConfirmsDeletion;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Price zones of the website calculator: all zones on one map, and the list. A new zone is created here with its
 * name and level, then drawn and priced on its own page (PricingZoneEdit).
 */
#[Title('Qiymət zonaları')]
class PricingZones extends Component
{
    use ConfirmsDeletion, HasAbilities, Toasts;

    public bool $showForm = false;

    public string $name = '';

    public string $level = '1';

    public string $color = '#2563EB';

    protected function abilities(): array
    {
        return ['create' => 'pricing_update', 'update' => 'pricing_update', 'delete' => 'pricing_update'];
    }

    protected function deletableQuery(): Builder
    {
        return PricingZone::query();
    }

    public function create(): void
    {
        $this->authorizeAction('create');
        $this->resetValidation();
        $this->reset('name', 'level', 'color');
        $this->level = (string) ((int) PricingZone::query()->max('level') + 1);
        $this->showForm = true;
    }

    public function store(): void
    {
        $this->authorizeAction('create');
        $data = $this->validate([
            'name' => ['required', 'string', 'max:100', 'unique:pricing_zones,name'],
            'level' => ['required', 'integer', 'min:1', 'max:1000'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], attributes: ['name' => 'Ad', 'level' => 'Səviyyə', 'color' => 'Rəng']);

        $zone = PricingZone::create([...$data, 'color' => strtoupper($data['color'])]);
        $this->showForm = false;

        $this->redirectRoute('admin.pricing-zones.edit', $zone, navigate: true);
    }

    public function render()
    {
        $zones = PricingZone::query()
            ->withGeoJson()
            ->withCount(['tariffs as active_tariffs_count' => fn ($q) => $q->where('status', true)])
            ->orderByDesc('level')
            ->orderBy('name')
            ->get();

        return view('pricing::pricing-zones', [
            'zones' => $zones,
            'mapZones' => $zones->map(fn ($z) => ['id' => $z->id, 'name' => $z->name, 'color' => $z->color, 'level' => $z->level, 'status' => $z->status, 'geojson' => $z->geojson])->values(),
        ]);
    }
}
