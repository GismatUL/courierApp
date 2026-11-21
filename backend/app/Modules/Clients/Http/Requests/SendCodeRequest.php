<?php

namespace App\Modules\Clients\Http\Requests;

class SendCodeRequest extends PhoneRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['phone' => $this->phoneRules()];
    }
}
