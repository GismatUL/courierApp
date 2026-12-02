<?php

namespace App\Modules\Orders\Models;

use App\Modules\Clients\Models\ClientAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The client's rating of a delivered order (one per order); kept with the courier for their average. */
class OrderRating extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['stars' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(ClientAccount::class, 'client_account_id');
    }
}
