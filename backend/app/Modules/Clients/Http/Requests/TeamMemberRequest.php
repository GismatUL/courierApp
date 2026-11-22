<?php

namespace App\Modules\Clients\Http\Requests;

use App\Modules\Clients\Enums\TeamRole;
use Illuminate\Validation\Rule;

class TeamMemberRequest extends PhoneRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->isMethod('post')) {
            parent::prepareForValidation();
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'phone' => $this->isMethod('post') ? $this->phoneRules() : ['prohibited'],
            'name' => [$this->isMethod('post') ? 'nullable' : 'prohibited', 'string', 'max:100'],
            'role' => ['required', Rule::enum(TeamRole::class)],
        ];
    }
}
