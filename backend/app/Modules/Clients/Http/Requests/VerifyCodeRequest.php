<?php

namespace App\Modules\Clients\Http\Requests;

use App\Modules\Clients\Enums\AccountType;
use Illuminate\Validation\Rule;

class VerifyCodeRequest extends PhoneRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'phone' => $this->phoneRules(),
            'code' => ['required', 'string', 'digits:6'],
            'type' => ['sometimes', Rule::enum(AccountType::class)], // only used when the number is new
        ];
    }

    public function accountType(): AccountType
    {
        return AccountType::tryFrom((string) $this->validated('type')) ?? AccountType::Individual;
    }
}
