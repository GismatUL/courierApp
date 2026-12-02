<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Website\Http\Resources\CityResource;
use App\Modules\Website\Http\Resources\FaqResource;
use App\Modules\Website\Models\City;
use App\Modules\Website\Models\Faq;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Read-only website content: GET /api/v1/cities, /api/v1/faq. */
class ContentController
{
    public function cities(): AnonymousResourceCollection
    {
        return CityResource::collection(City::active()->ordered()->get());
    }

    public function faq(): AnonymousResourceCollection
    {
        return FaqResource::collection(Faq::active()->ordered()->get());
    }
}
