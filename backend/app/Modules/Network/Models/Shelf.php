<?php

namespace App\Modules\Network\Models;

use App\Modules\Parcels\Models\Parcel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Warehouse box/shelf that groups parcels of one zone for a courier route (spec §7.6). */
#[Fillable(['name', 'code', 'zone_id', 'limit', 'status'])]
class Shelf extends Model
{
    protected $attributes = ['status' => true];

    protected function casts(): array
    {
        return ['limit' => 'integer', 'status' => 'boolean'];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /** Parcels currently in this box (spec §5.2). */
    public function parcels(): HasMany
    {
        return $this->hasMany(Parcel::class);
    }

    public function deletionBlocker(): ?string
    {
        return $this->parcels()->exists() ? 'Qutuda paket var; əvvəlcə paketləri boşaldın.' : null;
    }
}
