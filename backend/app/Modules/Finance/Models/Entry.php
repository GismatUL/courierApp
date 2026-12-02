<?php

namespace App\Modules\Finance\Models;

use App\Modules\Access\Models\User;
use App\Modules\Couriers\Enums\BalanceChannel;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Network\Models\Hub;
use App\Modules\Parcels\Models\Parcel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Shared shape of an income and an expense row (spec §8.2–8.3). Created only through FinanceEntries. */
abstract class Entry extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2', 'pay_type' => BalanceChannel::class];
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(AccountHead::class, 'account_head_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class, 'delivery_man_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function hub(): BelongsTo
    {
        return $this->belongsTo(Hub::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Who the money came from / went to, for the "Təfərrüatlar" column. */
    public function party(): ?string
    {
        return $this->courier?->user->name ?? $this->merchant?->business_name ?? $this->hub?->name ?? $this->user?->name;
    }
}
