<?php

namespace App\Modules\Clients\Http\Requests;

class LoginRequest extends PhoneRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'phone' => $this->phoneRules(),
            'password' => ['required', 'string', 'max:255'],
        ];
    }
}
