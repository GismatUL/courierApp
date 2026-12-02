<?php

namespace App\Modules\Website\Models;

use App\Modules\Website\Support\AzSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A place the website delivers to, grouped by economic region (city picker, courier sign-up, /cities/{slug}).
 * The slug always follows the name, because the website builds city links from names.
 * Empty delivery_* / vehicles_note fields fall back to the region's defaults (Services\CityPages).
 */
#[Fillable(['name', 'region', 'is_popular', 'position', 'status', 'delivery_time', 'delivery_note', 'vehicles_note'])]
class City extends Model
{
    protected $attributes = ['status' => true, 'is_popular' => false, 'position' => 0];

    /** A mutator, not a saving event: seeders run with model events off (WithoutModelEvents). */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value) => ['name' => $value, 'slug' => AzSlug::make($value)]);
    }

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
