<?php

namespace App\Modules\Clients\Http\Resources;

use App\Modules\Clients\Models\ClientAccount;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

class TeamMemberResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        /** @var ClientAccount $member */
        $member = $this->resource;
        $role = $member->effectiveRole();

        return [
            'id' => $member->id,
            'name' => $member->name,
            'phone' => $member->phone,
            'role' => $role?->value,
            'role_label' => $role?->label(),
            'is_owner' => $member->business_id === null,
            'last_login_at' => $member->last_login_at?->timezone('Asia/Baku')->toIso8601String(),
        ];
    }
}
