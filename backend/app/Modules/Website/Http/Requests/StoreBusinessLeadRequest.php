<?php

namespace App\Modules\Website\Http\Requests;

use App\Modules\Website\Enums\MonthlyVolume;
use App\Shared\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBusinessLeadRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'company' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:'.Phone::PATTERN],
            'monthly_volume' => ['required', Rule::enum(MonthlyVolume::class)],
            'consent' => ['accepted'],
        ];
    }
}
