<?php

namespace App\Modules\Pricing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** GET /api/v1/places/pin: a point chosen on the map, inside Azerbaijan, with the address text to keep. */
class PinRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'lat' => ['required', 'numeric', 'between:38.39,41.91'],
            'lng' => ['required', 'numeric', 'between:44.76,50.63'],
            'label' => ['nullable', 'string', 'max:250'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lat.between' => __('Nöqtə Azərbaycan ərazisində olmalıdır.'),
            'lng.between' => __('Nöqtə Azərbaycan ərazisində olmalıdır.'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['lat' => __('Enlik'), 'lng' => __('Uzunluq'), 'label' => __('Ünvan')];
    }
}
