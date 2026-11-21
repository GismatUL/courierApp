<?php

namespace App\Modules\Pricing\Livewire\Forms;

use App\Modules\Pricing\Models\VehicleTariff;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Prices of one vehicle class. The vehicle itself is fixed (one row per class). */
class TariffForm extends Form
{
    public const FIELDS = ['base', 'per_km', 'per_stop', 'per_wait_min', 'per_kg', 'free_kg', 'max_kg'];

    #[Locked]
    public ?int $id = null;

    public string $base = '';

    public string $per_km = '';

    public string $per_stop = '';

    public string $per_wait_min = '';

    public string $per_kg = '';

    public string $free_kg = '';

    public string $max_kg = '';

    public bool $status = true;

    public function setRecord(int $id): void
    {
        $this->reset();
        $tariff = VehicleTariff::findOrFail($id);
        $this->id = $tariff->id;
        $this->status = $tariff->status;

        foreach (self::FIELDS as $field) {
            $this->{$field} = (string) $tariff->{$field};
        }
    }

    protected function rules(): array
    {
        return [
            ...array_fill_keys(self::FIELDS, ['required', 'numeric', 'min:0', 'max:100000', 'decimal:0,2']),
            'max_kg' => ['required', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2', 'gte:free_kg'],
            'status' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'base' => 'Başlanğıc tarif', 'per_km' => 'Hər km', 'per_stop' => 'Hər əlavə ünvan', 'per_wait_min' => 'Gözləmə (dəq)',
            'per_kg' => 'Hər əlavə kq', 'free_kg' => 'Pulsuz çəki', 'max_kg' => 'Maksimum çəki',
        ];
    }

    public function save(): string
    {
        VehicleTariff::findOrFail($this->id)->update($this->validate());

        return 'Tarif yeniləndi.';
    }
}
