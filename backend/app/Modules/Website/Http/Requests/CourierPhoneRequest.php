<?php

namespace App\Modules\Website\Http\Requests;

use App\Shared\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

/** Resend (phone) or confirm (phone + code) the SMS code of a courier application. */
class CourierPhoneRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:'.Phone::PATTERN],
            'code' => [$this->routeIs('api.courier-applications.verify') ? 'required' : 'prohibited', 'string', 'digits:6'],
        ];
    }
}
