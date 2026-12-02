<?php

namespace App\Modules\Orders\Services;

use App\Modules\Clients\Enums\AccountType;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\ClientInvoice;
use App\Modules\Orders\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Monthly statements for business accounts: every order delivered in the month (Baku time) that is not on a
 * statement yet, with totals per payment method. One statement per account and month; an order is on one only.
 */
class ClientInvoices
{
    /** @return Collection<int, ClientInvoice> statements issued now (accounts without new deliveries get none) */
    public function issueForMonth(CarbonImmutable $month): Collection
    {
        return ClientAccount::query()
            ->where('type', AccountType::Business)->whereNull('business_id')
            ->whereIn('id', $this->deliveredIn($month)->select('client_account_id'))
            ->get()
            ->map(fn (ClientAccount $business) => $this->issue($business, $month))
            ->filter()
            ->values();
    }

    public function issue(ClientAccount $business, CarbonImmutable $month): ?ClientInvoice
    {
        $period = $month->timezone('Asia/Baku')->startOfMonth();

        return DB::transaction(function () use ($business, $period) {
            if (ClientInvoice::query()->where('client_account_id', $business->id)->whereDate('period', $period->toDateString())->exists()) {
                return null;
            }

            $orders = $this->deliveredIn($period)->where('client_account_id', $business->id)->lockForUpdate()->get(['id', 'total', 'payment_method']);

            if ($orders->isEmpty()) {
                return null;
            }

            $invoice = ClientInvoice::create([
                'client_account_id' => $business->id,
                'number' => sprintf('INV-%s-%05d', $period->format('Ym'), $business->id),
                'period' => $period->toDateString(),
                'orders_count' => $orders->count(),
                'total' => number_format((float) $orders->sum('total'), 2, '.', ''),
                'totals_by_method' => $orders->groupBy('payment_method')
                    ->map(fn ($group) => number_format((float) $group->sum('total'), 2, '.', ''))->all(),
                'issued_at' => now(),
            ]);

            Order::query()->whereKey($orders->pluck('id'))->update(['client_invoice_id' => $invoice->id]);

            return $invoice;
        });
    }

    private function deliveredIn(CarbonImmutable $month)
    {
        $start = $month->timezone('Asia/Baku')->startOfMonth();

        return Order::query()
            ->where('status', OrderStatus::Delivered)
            ->whereNull('client_invoice_id')
            ->where('delivered_at', '>=', $start->utc())
            ->where('delivered_at', '<', $start->addMonth()->utc());
    }
}
