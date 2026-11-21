<?php

namespace App\Modules\Clients\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A saved address of a website account ("Saxlanmış ünvanlar"). */
#[Fillable(['label', 'address', 'latitude', 'longitude', 'entrance', 'floor', 'apartment', 'contact_name', 'contact_phone', 'note'])]
class ClientAddress extends Model
{
    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(ClientAccount::class, 'client_account_id');
    }
}
