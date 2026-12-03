<?php

namespace App\Modules\Website\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** An industry landing page (/solutions/{slug}): online shops, restaurants, pharmacies… */
#[Fillable(['slug', 'icon', 'title', 'short', 'lead', 'points', 'vehicle', 'extras', 'for_business', 'position', 'status'])]
class Solution extends Model
{
    /** Icon names the website's FigmaIcon knows. */
    public const ICONS = ['box', 'bag', 'food', 'doc', 'flower', 'shield', 'truck', 'money', 'clock'];

    protected $attributes = ['status' => true, 'for_business' => true, 'position' => 0];

    protected function casts(): array
    {
        return ['points' => 'array', 'extras' => 'array', 'for_business' => 'boolean', 'status' => 'boolean', 'position' => 'integer'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    public function deletionBlocker(): ?string
    {
        return null;
    }
}
