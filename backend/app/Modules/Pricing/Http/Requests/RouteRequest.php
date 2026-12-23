<?php

namespace App\Modules\Pricing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Body of POST /api/v1/route: the stops filled in so far, in the same form as in a quote. */
class RouteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'stops' => ['required', 'array', 'min:1', 'max:'.QuoteRequest::MAX_STOPS],
            'stops.*.address' => ['required', 'string', 'max:500'],
            'stops.*.place_id' => ['sometimes', 'nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['stops' => __('Ünvanlar'), 'stops.*.address' => __('Ünvan')];
    }
}
