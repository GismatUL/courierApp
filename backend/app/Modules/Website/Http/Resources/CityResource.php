<?php

namespace App\Modules\Website\Http\Resources;

use App\Modules\Website\Models\City;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/** @mixin City */
class CityResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'region' => $this->region,
            'popular' => $this->is_popular,
        ];
    }
}
