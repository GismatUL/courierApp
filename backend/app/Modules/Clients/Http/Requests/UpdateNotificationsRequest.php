<?php

namespace App\Modules\Clients\Http\Requests;

use App\Modules\Clients\Models\ClientAccount;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return collect(ClientAccount::NOTIFICATIONS)->map(fn () => ['required', 'boolean'])->all();
    }
}
