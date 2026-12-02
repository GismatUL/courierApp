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

    public function setRecord(?int $id): void
    {
        $this->reset();

        if ($id === null) {
            $this->position = (int) City::max('position') + 1;

            return;
        }

        $city = City::findOrFail($id);
        $this->fill($city->only(['id', 'name', 'region', 'is_popular', 'position', 'status']));
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('cities', 'name')->ignore($this->id)],
            'region' => ['required', 'string', 'max:100'],
            'is_popular' => ['boolean'],
            'position' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['name' => 'Ad', 'region' => 'Region', 'position' => 'Sıra'];
    }

    public function save(): string
    {
        $data = $this->validate();

        if ($this->id) {
            City::findOrFail($this->id)->update($data);

            return 'Şəhər yeniləndi.';
        }

        City::create($data);

        return 'Şəhər əlavə edildi.';
    }
}
