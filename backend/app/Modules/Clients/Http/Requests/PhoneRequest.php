<?php

namespace App\Modules\Clients\Http\Requests;

use App\Shared\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

/** Base for requests that carry the client's phone: normalised to +994XXXXXXXXX before validation. */
abstract class PhoneRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
    }

    /** @return array<int, string> */
    protected function phoneRules(): array
    {
        return ['required', 'string', 'regex:'.Phone::PATTERN];
    }
}
