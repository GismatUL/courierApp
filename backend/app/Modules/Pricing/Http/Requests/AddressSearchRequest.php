<?php

namespace App\Modules\Pricing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Query of GET /api/v1/places; fewer than 3 characters return no suggestions. */
class AddressSearchRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['q' => ['required', 'string', 'max:200']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['q' => __('Ünvan')];
    }
}
