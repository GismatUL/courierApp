<?php

namespace App\Modules\Orders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A point of the route: position 0 is the pickup, the rest are drop-offs in order. */
class OrderStop extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** PostGIS geography (WKB); read with ST_X/ST_Y when needed. */
    protected $hidden = ['location'];

    protected function casts(): array
    {
        return ['cash_amount' => 'decimal:2', 'position' => 'integer', 'contactless' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
