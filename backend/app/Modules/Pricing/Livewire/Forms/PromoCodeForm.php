<?php

namespace App\Modules\Pricing\Livewire\Forms;

use App\Modules\Pricing\Enums\PromoType;
use App\Modules\Pricing\Models\PromoCode;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class PromoCodeForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $code = '';

    public string $type = 'percent';

    public string $value = '';

    public string $min_subtotal = '0';

    public string $max_uses = '';

    public string $max_uses_per_client = '';

    public string $starts_at = '';

    public string $ends_at = '';

    public bool $status = true;

    public function setRecord(?int $id): void
    {
        $this->reset();

        if ($id === null) {
            return;
        }

        $promo = PromoCode::findOrFail($id);
        $this->fill([
            'id' => $promo->id,
            'code' => $promo->code,
            'type' => $promo->type->value,
            'value' => (string) $promo->value,
            'min_subtotal' => (string) $promo->min_subtotal,
            'max_uses' => (string) $promo->max_uses,
            'max_uses_per_client' => (string) $promo->max_uses_per_client,
            'starts_at' => $promo->starts_at?->timezone('Asia/Baku')->format('Y-m-d\TH:i') ?? '',
            'ends_at' => $promo->ends_at?->timezone('Asia/Baku')->format('Y-m-d\TH:i') ?? '',
            'status' => $promo->status,
        ]);
    }

    protected function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/u', Rule::unique('promo_codes', 'code')->ignore($this->id)],
            'type' => ['required', Rule::enum(PromoType::class)],
            'value' => ['required', 'numeric', 'gt:0', 'decimal:0,2', $this->type === 'percent' ? 'max:100' : 'max:100000'],
            'min_subtotal' => ['required', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'max_uses_per_client' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return ['code.regex' => 'Kod yalnız latın hərfləri, rəqəmlər, «-» və «_» ola bilər.'];
    }

    protected function validationAttributes(): array
    {
        return [
            'code' => 'Kod', 'type' => 'Növ', 'value' => 'Endirim', 'min_subtotal' => 'Minimum sifariş',
            'max_uses' => 'Ümumi limit', 'max_uses_per_client' => 'Müştəri limiti', 'starts_at' => 'Başlama', 'ends_at' => 'Bitmə',
        ];
    }

    public function save(): string
    {
        $this->code = mb_strtoupper(trim($this->code));
        $data = $this->validate();
        // Times are entered in Baku time.
        $time = fn (?string $value) => $value ? Carbon::parse($value, 'Asia/Baku')->utc() : null;
        $data = [
            ...$data,
            'max_uses' => $data['max_uses'] ?: null,
            'max_uses_per_client' => $data['max_uses_per_client'] ?: null,
            'starts_at' => $time($data['starts_at']),
            'ends_at' => $time($data['ends_at']),
        ];

        if ($this->id) {
            PromoCode::findOrFail($this->id)->update($data);

            return 'Promokod yeniləndi.';
        }

        PromoCode::create($data);

        return 'Promokod yaradıldı.';
    }
}
