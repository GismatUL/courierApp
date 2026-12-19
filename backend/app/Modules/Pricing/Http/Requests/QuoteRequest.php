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
            'weight' => ['required', 'numeric', 'gt:0', 'max:5000'],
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

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            // Laravel has no Azerbaijani text for an array's min
            'stops.min' => __('Götürülmə və ən azı bir çatdırılma ünvanı lazımdır.'),
            'stops.max' => __('Ən çox :max ünvan əlavə etmək olar.'),
            'weight.gt' => __('Çəki 0-dan böyük olmalıdır.'),
        ];
    }

    /** Vehicles that take loaders: a walking or moto courier carries the parcel alone. */
    public const LOADER_VEHICLES = ['car', 'truck'];

    /**
     * Rules across fields: loaders only with a car or a truck; a drop-off may not be the pickup address.
     * PlaceOrderRequest calls this too.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ((int) $this->input('extras.loaders', 0) > 0 && ! in_array($this->input('vehicle'), self::LOADER_VEHICLES, true)) {
                $v->errors()->add('extras.loaders', __('Yükdaşıyan köməkçi yalnız avtomobil və yük maşını ilə mümkündür.'));
            }

            $stops = array_values(array_filter((array) $this->input('stops'), 'is_array'));
            $same = fn (array $s) => mb_strtolower(preg_replace('/[\s,.]+/u', ' ', trim((string) ($s['address'] ?? ''))));
            if ($stops !== [] && $same($stops[0]) !== '') {
                foreach (array_slice($stops, 1, null, true) as $i => $stop) {
                    if ($same($stop) === $same($stops[0])) {
                        $v->errors()->add("stops.{$i}.address", __('Çatdırılma ünvanı götürülmə ünvanı ilə eyni ola bilməz.'));
                    }
                }
            }
        });
    }
}
