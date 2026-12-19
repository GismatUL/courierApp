<?php

namespace App\Modules\Orders\Http\Requests;

use App\Modules\Pricing\Http\Requests\QuoteRequest;
use App\Shared\Support\Phone;
use Illuminate\Validation\Rule;

/** POST /api/v1/orders: everything a quote needs, plus the stops' contacts and the payment method. */
class PlaceOrderRequest extends QuoteRequest
{
    protected function prepareForValidation(): void
    {
        $stops = $this->input('stops');

        if (is_array($stops)) {
            $this->merge(['stops' => array_map(fn ($s) => is_array($s) && filled($s['contact_phone'] ?? null)
                ? [...$s, 'contact_phone' => Phone::normalize($s['contact_phone'])]
                : $s, $stops)]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // An exact time ("dəqiq vaxt") needs the time itself, at least on the pickup.
            'stops.0.time_window' => [Rule::requiredIf(fn () => $this->input('mode') === 'exact'), 'nullable', 'string', 'max:60'],
            'stops.*.time_window' => ['nullable', 'string', 'max:60'],
            'stops.*.contact_name' => ['nullable', 'string', 'max:100'],
            'stops.*.contact_phone' => ['nullable', 'string', 'regex:'.Phone::PATTERN],
            'stops.*.entrance' => ['nullable', 'string', 'max:100'],
            'stops.*.note' => ['nullable', 'string', 'max:500'],
            'stops.*.cash_amount' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'stops.*.contactless' => ['sometimes', 'boolean'],
            'contents' => ['nullable', 'string', 'max:200'],
            'fragile' => ['sometimes', 'boolean'],
            'oversize' => ['sometimes', 'boolean'],
            'payment_method' => ['required', Rule::in(['cash', 'card', 'balance'])],
        ];
    }

    /** The courier must be able to call every recipient: each drop-off (not the pickup) needs a phone; no contactless hand-over with cash. */
    public function withValidator($validator): void
    {
        parent::withValidator($validator);

        $validator->after(function ($v) {
            foreach (array_slice((array) $this->input('stops'), 1, null, true) as $i => $stop) {
                if (blank($stop['contact_phone'] ?? null)) {
                    $v->errors()->add("stops.{$i}.contact_phone", __('Alıcının telefonu mütləq doldurulmalıdır.'));
                }
                // Cash is handed over in person: it cannot be left at the door.
                if (filter_var($stop['contactless'] ?? false, FILTER_VALIDATE_BOOL) && (float) ($stop['cash_amount'] ?? 0) > 0) {
                    $v->errors()->add("stops.{$i}.contactless", __('Nağd pul toplanan ünvanda kontaktsız çatdırılma mümkün deyil.'));
                }
            }
        });
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'stops.*.contact_phone' => __('Telefon'),
            'stops.*.contact_name' => __('Ad'),
            'stops.*.cash_amount' => __('Məbləğ'),
            'payment_method' => __('Ödəniş üsulu'),
            'contents' => __('Bağlamada nə var'),
            'stops.0.time_window' => __('Götürülmə vaxtı'),
        ];
    }
}
