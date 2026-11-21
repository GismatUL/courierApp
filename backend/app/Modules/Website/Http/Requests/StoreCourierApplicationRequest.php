<?php

namespace App\Modules\Website\Http\Requests;

use App\Modules\Website\Enums\Vehicle;
use App\Shared\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCourierApplicationRequest extends FormRequest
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
            'phone' => ['required', 'string', 'regex:'.Phone::PATTERN],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('status', true)],
            'vehicle' => ['required', Rule::enum(Vehicle::class)],
            'adult' => ['accepted'],
            'consent' => ['accepted'],
        ];
    }
}
