<?php

namespace App\Modules\Orders\Listeners;

use App\Modules\Clients\Events\PaymentSucceeded;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Services\Wallet;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Events\OrderStatusChanged;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Money side of a website order's payment status:
 *  - a card payment went through → the order is paid (or, if it was cancelled meanwhile, refunded to the wallet);
 *  - a paid order is cancelled → its price goes back to the account's wallet (card payments too: no card
 *    refunds through the placeholder provider; decided for now, see the payments task notes).
 */
class SettleOrderPayment
{
    public function __construct(private readonly Wallet $wallet) {}

    public function paid(PaymentSucceeded $event): void
    {
        DB::transaction(function () use ($event) {
            $order = Order::query()->lockForUpdate()->find($event->payment->order_id);

            if (! $order || $order->payment_status !== 'pending') {
                return;
            }

            $order->forceFill(['payment_status' => 'paid'])->save();

            if ($order->status === OrderStatus::Cancelled) {
                $this->refund($order);
            }
        });
    }

    public function cancelled(OrderStatusChanged $event): void
    {
        if ($event->to !== OrderStatus::Cancelled) {
            return;
        }

        DB::transaction(function () use ($event) {
            $order = Order::query()->lockForUpdate()->find($event->order->id);

            if ($order?->payment_status === 'paid') {
                $this->refund($order);
            }
        });
    }

    private function refund(Order $order): void
    {
        $this->wallet->credit(ClientAccount::findOrFail($order->client_account_id), (string) $order->total, 'refund', $order, __('Ləğv edilmiş sifariş #:id', ['id' => $order->tracking_id]));
        $order->forceFill(['payment_status' => 'refunded'])->save();
    }
}
