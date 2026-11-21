<?php

namespace App\Modules\Clients\Http\Resources;

use App\Modules\Clients\Models\ClientAccount;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/** @mixin ClientAccount */
class ClientResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'has_password' => $this->hasPassword(),
            'notifications' => [...ClientAccount::NOTIFICATIONS, ...array_intersect_key((array) $this->notifications, ClientAccount::NOTIFICATIONS)],
            'created_at' => $this->created_at?->timezone('Asia/Baku')->toIso8601String(), // spec §12.2: ISO-8601, Asia/Baku
        ];
    }
}
