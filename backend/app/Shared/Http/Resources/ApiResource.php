<?php

namespace App\Shared\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/** Base for /api/v1 resources: Resource::collection($paginator) returns the spec's {data, meta} shape. */
abstract class ApiResource extends JsonResource
{
    protected static function newCollection($resource): ApiResourceCollection
    {
        return new ApiResourceCollection($resource, static::class);
    }
}
