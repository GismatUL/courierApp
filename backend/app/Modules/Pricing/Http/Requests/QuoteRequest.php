<?php

namespace App\Modules\Pricing\Http\Requests;

use App\Modules\Website\Enums\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Body of POST /api/v1/quote (also the pricing part of an order in step 5). */
class QuoteRequest extends FormRequest
{
    public const MAX_STOPS = 10;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'vehicle' => ['required', Rule::enum(Vehicle::class)],
            'mode' => ['required', Rule::in(['fast', 'scheduled', 'exact'])],
            'stops' => ['required', 'array', 'min:2', 'max:'.self::MAX_STOPS],
            'stops.*.address' => ['required', 'string', 'max:500'],
            // id of a chosen suggestion (GET /places); an invalid one is ignored and the text is located instead
            'stops.*.place_id' => ['sometimes', 'nullable', 'string', 'max:120'],
            'weight' => ['required', 'numeric', 'min:0', 'max:5000'],
            'extras' => ['sometimes', 'array:door_to_door,loaders,thermal_bag,sms'],
            'extras.door_to_door' => ['sometimes', 'boolean'],
            'extras.loaders' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'extras.thermal_bag' => ['sometimes', 'boolean'],
            'extras.sms' => ['sometimes', 'boolean'],
            'declared_value' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100000'],
            'promo' => ['sometimes', 'nullable', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['stops' => __('Ünvanlar'), 'stops.*.address' => __('Ünvan')];
    }
}
