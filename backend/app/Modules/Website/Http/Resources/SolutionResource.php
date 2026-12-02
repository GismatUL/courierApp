<?php

namespace App\Modules\Website\Http\Resources;

use App\Modules\Website\Models\Solution;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/** @mixin Solution */
class SolutionResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'icon' => $this->icon,
            'title' => $this->title,
            'short' => $this->short,
            'lead' => $this->lead,
            'points' => array_map(fn ($p) => ['title' => $p['title'], 'text' => $p['text']], $this->points ?? []),
            'vehicle' => $this->vehicle,
            'extras' => array_values($this->extras ?? []),
            'business' => $this->for_business,
        ];
    }
}
