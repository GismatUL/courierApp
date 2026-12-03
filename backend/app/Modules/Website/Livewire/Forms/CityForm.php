<?php

namespace App\Modules\Website\Livewire\Forms;

use App\Modules\Website\Models\City;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class CityForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $name = '';

    public string $region = '';

    public bool $is_popular = false;

    public int $position = 0;

    public bool $status = true;

    public string $delivery_time = '';

    public string $delivery_note = '';

    public string $vehicles_note = '';

    public function setRecord(?int $id): void
    {
        $this->reset();

        if ($id === null) {
            $this->position = (int) City::max('position') + 1;

            return;
        }

        $city = City::findOrFail($id);
        $this->fill($city->only(['id', 'name', 'region', 'is_popular', 'position', 'status']));
        $this->delivery_time = (string) $city->delivery_time;
        $this->delivery_note = (string) $city->delivery_note;
        $this->vehicles_note = (string) $city->vehicles_note;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('cities', 'name')->ignore($this->id)],
            'region' => ['required', 'string', 'max:100'],
            'is_popular' => ['boolean'],
            'position' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => ['boolean'],
            'delivery_time' => ['nullable', 'string', 'max:60'],
            'delivery_note' => ['nullable', 'string', 'max:300'],
            'vehicles_note' => ['nullable', 'string', 'max:150'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['name' => 'Ad', 'region' => 'Region', 'position' => 'Sıra', 'delivery_time' => 'Çatdırılma müddəti', 'delivery_note' => 'Müddət haqqında qeyd', 'vehicles_note' => 'Nəqliyyat'];
    }

    public function save(): string
    {
        $data = $this->validate();
        foreach (['delivery_time', 'delivery_note', 'vehicles_note'] as $key) {
            $data[$key] = trim((string) $data[$key]) ?: null;
        }

        if ($this->id) {
            City::findOrFail($this->id)->update($data);

            return 'Şəhər yeniləndi.';
        }

        City::create($data);

        return 'Şəhər əlavə edildi.';
    }
}
