<?php

namespace App\Modules\Clients\Services;

use App\Modules\Clients\Events\PaymentSucceeded;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Models\Payment;
use App\Modules\Clients\Payments\PaymentProvider;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Card payments: start one (top-up or an order), send the payer to the provider's checkout, settle it once when
 * the provider confirms. A settled top-up credits the wallet; a settled order payment fires PaymentSucceeded.
 */
class Payments
{
    public function __construct(private readonly PaymentProvider $provider, private readonly Wallet $wallet) {}

    /** @return array{0: Payment, 1: string} the payment and the checkout URL */
    public function topUp(ClientAccount $account, string $amount): array
    {
        $min = (string) config('services.payments.min_top_up');
        $max = (string) config('services.payments.max_top_up');

        if (bccomp($amount, $min, 2) < 0 || bccomp($amount, $max, 2) > 0) {
            throw ValidationException::withMessages(['amount' => __('Məbləğ :min–:max ₼ arasında olmalıdır.', ['min' => $min, 'max' => $max])]);
        }

        return $this->start($account->account(), 'top_up', $amount);
    }

    /** @return array{0: Payment, 1: string} */
    public function forOrder(Order $order): array
    {
        return $this->start(ClientAccount::findOrFail($order->client_account_id), 'order', (string) $order->total, $order);
    }

    public function provider(): PaymentProvider
    {
        return $this->provider;
    }

    /** Settles a pending payment once; later calls (a repeated webhook, a double click) change nothing. */
    public function complete(Payment $payment, bool $success, ?string $providerRef = null, ?string $reason = null): Payment
    {
        [$payment, $settledNow] = DB::transaction(function () use ($payment, $success, $providerRef, $reason) {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->status !== 'pending') {
                return [$locked, false];
            }

            $locked->forceFill([
                'status' => $success ? 'succeeded' : 'failed',
                'provider_ref' => $providerRef ?? $locked->provider_ref,
                'failure_reason' => $success ? null : ($reason ?? __('Ödəniş alınmadı.')),
                'paid_at' => $success ? now() : null,
            ])->save();

            if ($success && $locked->purpose === 'top_up') {
                $this->wallet->credit($locked->account, (string) $locked->amount, 'top_up', $locked, __('Kartla artırma'));
            }

            return [$locked, $success];
        });

        if ($settledNow && $payment->purpose === 'order') {
            PaymentSucceeded::dispatch($payment);
        }

        return $payment;
    }

    /** @return array{0: Payment, 1: string} */
    private function start(ClientAccount $account, string $purpose, string $amount, ?Order $order = null): array
    {
        $payment = Payment::create([
            'uuid' => (string) Str::uuid(),
            'client_account_id' => $account->id,
            'purpose' => $purpose,
            'order_id' => $order?->id,
            'amount' => $amount,
            'provider' => $this->provider->name(),
        ]);

        $url = $this->provider->checkoutUrl($payment);
        $payment->save();

        return [$payment, $url];
    }
}
