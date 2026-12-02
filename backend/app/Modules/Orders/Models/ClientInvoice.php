<?php

namespace App\Modules\Orders\Models;

use App\Modules\Clients\Models\ClientAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A business account's monthly statement of delivered orders. Issued only by ClientInvoices. */
class ClientInvoice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'period' => 'date',
            'total' => 'decimal:2',
            'totals_by_method' => 'array',
            'issued_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(ClientAccount::class, 'client_account_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->orderBy('delivered_at');
    }
}
