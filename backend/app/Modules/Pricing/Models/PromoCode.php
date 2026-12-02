<?php

namespace App\Modules\Pricing\Models;

use App\Modules\Pricing\Enums\PromoType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'type', 'value', 'min_subtotal', 'max_uses', 'max_uses_per_client', 'starts_at', 'ends_at', 'status'])]
class PromoCode extends Model
{
    protected $attributes = ['status' => true, 'min_subtotal' => 0, 'used_count' => 0];

    protected function casts(): array
    {
        return [
            'type' => PromoType::class,
            'value' => 'decimal:2',
            'min_subtotal' => 'decimal:2',
            'max_uses' => 'integer',
            'max_uses_per_client' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => 'boolean',
        ];
    }

    /** Codes are case-insensitive: stored and looked up upper-case. */
    protected function code(): Attribute
    {
        return Attribute::set(fn (string $value) => mb_strtoupper(trim($value)));
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(PromoRedemption::class);
    }

    public function deletionBlocker(): ?string
    {
        return $this->redemptions()->exists()
            ? 'Bu promokod artıq istifadə olunub; silmək əvəzinə passiv edin.'
            : null;
    }
}
