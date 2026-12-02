<?php

namespace App\Modules\Pricing\Livewire\Forms;

use App\Modules\Pricing\Models\PriceExtra;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Label, price and status of an extra; its code stays fixed. */
class PriceExtraForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $label = '';

    public string $price = '';

    public bool $status = true;

    public function setRecord(int $id): void
    {
        $this->reset();
        $extra = PriceExtra::findOrFail($id);
        $this->fill(['id' => $extra->id, 'label' => $extra->label, 'price' => (string) $extra->price, 'status' => $extra->status]);
    }

    protected function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'status' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['label' => 'Ad', 'price' => 'Qiymət'];
    }

    public function save(): string
    {
        PriceExtra::findOrFail($this->id)->update($this->validate());

        return 'Xidmət yeniləndi.';
    }
}
