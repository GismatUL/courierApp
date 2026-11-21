<?php

namespace App\Modules\Clients\Http\Resources;

use App\Modules\Clients\Models\ClientAddress;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/** @mixin ClientAddress */
class AddressResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...$this->only(['label', 'address', 'latitude', 'longitude', 'entrance', 'floor', 'apartment', 'contact_name', 'contact_phone', 'note']),
        ];
    }
}
