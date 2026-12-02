<?php

namespace App\Modules\Finance;

use App\Modules\Finance\Livewire\MerchantInvoiceTab;
use App\Modules\Finance\Services\RecordDeliveryFee;
use App\Modules\Parcels\Events\ParcelStatusChanged;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

/** Hesablar, Gəlir, Xərc, Bank əməliyyatları and merchant invoices (spec §8.1–8.4, §6.5). */
class FinanceServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Finance';
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(ParcelStatusChanged::class, RecordDeliveryFee::class);
        Livewire::component('finance-merchant-invoices', MerchantInvoiceTab::class);
    }
}
