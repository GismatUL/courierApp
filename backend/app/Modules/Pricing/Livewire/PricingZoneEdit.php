<?php

namespace App\Modules\Pricing\Livewire;

use App\Modules\Pricing\Models\PricingZone;
use App\Modules\Pricing\Models\VehicleTariff;
use App\Modules\Pricing\Services\ZoneArea;
use App\Modules\Website\Enums\Vehicle;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Component;

/**
 * One price zone: name, level and colour, its area drawn on the map, and a tariff per vehicle class.
 * A vehicle that is switched off is not offered for routes priced by this zone.
 */
class PricingZoneEdit extends Component
{
    use HasAbilities, Toasts;

    public const FIELDS = ['base', 'included_km', 'per_km', 'per_stop', 'per_wait_min', 'per_kg', 'free_kg', 'max_kg'];

    /** May be left empty: saved as 0. */
    public const OPTIONAL = ['included_km', 'per_stop', 'per_wait_min', 'per_kg', 'free_kg'];

    public PricingZone $zone;

    public string $name = '';

    public string $level = '1';

    public string $color = '#2563EB';

    public string $note = '';

    public bool $status = true;

    /** GeoJSON of the drawn area, set by the map ("" = not drawn). */
    public string $area = '';

    /** @var array<string, array<string, string|bool>> vehicle => enabled + FIELDS */
    public array $rows = [];

    protected function abilities(): array
    {
        return ['update' => 'pricing_update'];
    }

    public function mount(PricingZone $zone): void
    {
        $this->zone = $zone;
        $this->name = $zone->name;
        $this->level = (string) $zone->level;
        $this->color = $zone->color;
        $this->note = (string) $zone->note;
        $this->status = $zone->status;
        $this->area = (string) PricingZone::query()->withGeoJson()->whereKey($zone->id)->value('geojson');

        $existing = $zone->tariffs()->get()->keyBy(fn ($t) => $t->vehicle->value);
        $defaults = VehicleTariff::query()->get()->keyBy(fn ($t) => $t->vehicle->value);

        foreach (Vehicle::cases() as $vehicle) {
            $row = $existing->get($vehicle->value);
            $this->rows[$vehicle->value] = $row
                ? $this->rowFrom($row, $row->status)
                : $this->rowFrom($defaults->get($vehicle->value), false);
        }
    }

    /** Fills every vehicle with the general tariffs (Tariflər page) as a starting point. */
    public function copyDefaults(): void
    {
        $this->authorizeAction('update');
        $defaults = VehicleTariff::query()->get()->keyBy(fn ($t) => $t->vehicle->value);

        if ($defaults->isEmpty()) {
            $this->toast('«Tariflər» səhifəsində ümumi tarif yoxdur — köçürüləcək heç nə tapılmadı.', 'error');

            return;
        }

        foreach (Vehicle::cases() as $vehicle) {
            if ($tariff = $defaults->get($vehicle->value)) {
                $this->rows[$vehicle->value] = $this->rowFrom($tariff, $tariff->status);
            }
        }

        $this->toast('Ümumi tariflər köçürüldü. Yoxlayıb yadda saxlayın.');
    }

    protected function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100', Rule::unique('pricing_zones', 'name')->ignore($this->zone->id)],
            'level' => ['required', 'integer', 'min:1', 'max:1000'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'note' => ['nullable', 'string', 'max:1000'],
            'status' => ['boolean'],
            'area' => ['nullable', 'string', 'max:5000000'],
        ];

        foreach (Vehicle::cases() as $vehicle) {
            $key = "rows.{$vehicle->value}";
            $rules["{$key}.enabled"] = ['boolean'];

            foreach (self::FIELDS as $field) {
                $rules["{$key}.{$field}"] = ["exclude_unless:{$key}.enabled,true", 'required', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'];
            }

            $rules["{$key}.max_kg"] = ["exclude_unless:{$key}.enabled,true", 'required', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2', "gte:{$key}.free_kg"];
        }

        return $rules;
    }

    protected function validationAttributes(): array
    {
        $labels = ['base' => 'Başlanğıc tarif', 'included_km' => 'Daxil olan km', 'per_km' => 'Hər km', 'per_stop' => 'Hər əlavə ünvan',
            'per_wait_min' => 'Gözləmə (dəq)', 'per_kg' => 'Hər əlavə kq', 'free_kg' => 'Pulsuz çəki', 'max_kg' => 'Maksimum çəki'];
        $attributes = ['name' => 'Ad', 'level' => 'Səviyyə', 'color' => 'Rəng', 'note' => 'Qeyd', 'area' => 'Xəritə sahəsi'];

        foreach (Vehicle::cases() as $vehicle) {
            foreach ($labels as $field => $label) {
                $attributes["rows.{$vehicle->value}.{$field}"] = "{$vehicle->label()}: {$label}";
            }
        }

        return $attributes;
    }

    public function save(ZoneArea $areas): void
    {
        $this->authorizeAction('update');

        foreach ($this->rows as $vehicle => $row) {
            foreach (self::OPTIONAL as $field) {
                if (trim((string) ($row[$field] ?? '')) === '') {
                    $this->rows[$vehicle][$field] = '0';
                }
            }
        }

        $data = $this->validate();

        try {
            $polygons = $areas->parse($this->area);
        } catch (InvalidArgumentException $e) {
            $this->addError('area', $e->getMessage());

            return;
        }

        if ($data['status'] && $polygons === null) {
            $this->addError('area', 'Aktiv zona üçün xəritədə sahə çəkin (və ya zonanı passiv edin).');

            return;
        }

        if ($data['status'] && ! collect($this->rows)->contains(fn ($row) => ! empty($row['enabled']))) {
            $this->addError('rows', 'Aktiv zonada ən azı bir nəqliyyat növü açıq olmalıdır.');

            return;
        }

        try {
            DB::transaction(function () use ($data, $areas, $polygons) {
                $this->zone->update([
                    'name' => $data['name'], 'level' => (int) $data['level'], 'color' => strtoupper($data['color']),
                    'note' => $data['note'] ?: null, 'status' => $data['status'],
                ]);
                $areas->save($this->zone, $polygons);

                foreach (Vehicle::cases() as $vehicle) {
                    $row = $this->rows[$vehicle->value];
                    $tariff = $this->zone->tariffs()->where('vehicle', $vehicle->value)->first();

                    if (empty($row['enabled'])) {
                        $tariff?->update(['status' => false]); // prices are kept for when it is switched back on

                        continue;
                    }

                    $values = ['status' => true];

                    foreach (self::FIELDS as $field) {
                        $values[$field] = $row[$field];
                    }

                    $this->zone->tariffs()->updateOrCreate(['vehicle' => $vehicle->value], $values);
                }
            });
        } catch (InvalidArgumentException $e) {
            $this->addError('area', $e->getMessage());

            return;
        }

        $this->area = (string) PricingZone::query()->withGeoJson()->whereKey($this->zone->id)->value('geojson');
        $this->dispatch('zone-area-saved', area: $this->area);
        $this->toast('Zona yadda saxlanıldı.');
    }

    /** @return array<string, string|bool> */
    private function rowFrom(?object $tariff, bool $enabled): array
    {
        $row = ['enabled' => $enabled];

        foreach (self::FIELDS as $field) {
            $value = $tariff?->{$field};
            $row[$field] = $value === null ? (in_array($field, self::OPTIONAL, true) ? '0' : '') : (string) $value;
        }

        return $row;
    }

    public function render()
    {
        return view('pricing::pricing-zone-edit', [
            'vehicles' => Vehicle::cases(),
            'others' => PricingZone::query()->withGeoJson()->whereKeyNot($this->zone->id)->get()
                ->map(fn ($z) => ['id' => $z->id, 'name' => $z->name, 'color' => $z->color, 'level' => $z->level, 'geojson' => $z->geojson])->values(),
        ])->title("{$this->zone->name} — qiymət zonası");
    }
}
