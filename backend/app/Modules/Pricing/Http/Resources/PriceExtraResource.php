<?php

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Models\PriceExtra;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/** @mixin PriceExtra */
class PriceExtraResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return $this->only(['code', 'label', 'price']);
    }
}
