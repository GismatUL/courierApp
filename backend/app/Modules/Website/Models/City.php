<?php

namespace App\Modules\Website\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A place the website delivers to, grouped by economic region (city picker, courier sign-up). */
#[Fillable(['name', 'region', 'is_popular', 'position', 'status'])]
class City extends Model
{
    protected $attributes = ['status' => true, 'is_popular' => false, 'position' => 0];

    protected function casts(): array
    {
        return ['status' => 'boolean', 'is_popular' => 'boolean', 'position' => 'integer'];
    }

    public function courierApplications(): HasMany
    {
        return $this->hasMany(CourierApplication::class);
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
        return $this->courierApplications()->exists()
            ? 'Bu şəhərə kuryer müraciətləri bağlıdır; silmək əvəzinə passiv edin.'
            : null;
    }
}
