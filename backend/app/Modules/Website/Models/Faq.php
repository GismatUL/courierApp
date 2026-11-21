<?php

namespace App\Modules\Website\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A question of the homepage FAQ; question_short / answer_short are the mobile frame's wording. */
#[Fillable(['question', 'question_short', 'answer', 'answer_short', 'position', 'status'])]
class Faq extends Model
{
    protected $attributes = ['status' => true, 'position' => 0];

    protected function casts(): array
    {
        return ['status' => 'boolean', 'position' => 'integer'];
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
