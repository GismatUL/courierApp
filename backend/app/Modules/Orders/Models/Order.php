<?php

namespace App\Modules\Orders\Models;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Pricing\Models\PromoCode;
use App\Modules\Website\Enums\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** An on-demand website order. Created by OrderPlacement, moved through its statuses by OrderWorkflow only. */
class Order extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'vehicle' => Vehicle::class,
            'status' => OrderStatus::class,
            'weight' => 'decimal:2',
            'declared_value' => 'decimal:2',
            'extras' => 'array',
            'fragile' => 'boolean',
            'oversize' => 'boolean',
            'distance_km' => 'decimal:1',
            'price_lines' => 'array',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'assigned_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(ClientAccount::class, 'client_account_id');
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class, 'delivery_man_id');
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function stops(): HasMany
    {
        return $this->hasMany(OrderStop::class)->orderBy('position');
    }

    public function rating(): HasOne
    {
        return $this->hasOne(OrderRating::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    /** Tracking id, order number or a stop's address / phone. */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);

        return $query->where(fn ($q) => $q
            ->whereLike('tracking_id', '%'.ltrim(mb_strtoupper($term), '#').'%')
            ->orWhereHas('stops', fn ($s) => $s->whereLike('address', "%{$term}%")->orWhereLike('contact_phone', "%{$term}%")));
    }
}
