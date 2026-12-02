<?php

namespace App\Modules\Finance\Models;

use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Parcels\Models\Parcel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Partnyor fakturası (spec §6.5). Created, paid and deleted only through MerchantInvoices. */
class MerchantInvoice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date', 'period_to' => 'date', 'paid_at' => 'datetime', 'status' => InvoiceStatus::class,
            'total' => 'decimal:2', 'cash_collection' => 'decimal:2', 'payable' => 'decimal:2',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function parcels(): BelongsToMany
    {
        return $this->belongsToMany(Parcel::class, 'merchant_invoice_parcel')->withPivot('charge', 'collected');
    }
}
