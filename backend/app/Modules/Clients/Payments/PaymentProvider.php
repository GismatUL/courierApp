<?php

namespace App\Modules\Clients\Payments;

use App\Modules\Clients\Models\Payment;

/**
 * A card payment gateway. A real one (Payriff, Epoint, GoldenPay, …) registers the payment with the bank and
 * returns its hosted checkout page; the bank's confirmation then reaches Payments::complete() (webhook).
 */
interface PaymentProvider
{
    public function name(): string;

    /** Where to send the payer. May store the gateway's reference in $payment->provider_ref. */
    public function checkoutUrl(Payment $payment): string;

    /** Whether the website's test checkout may settle payments (only the placeholder provider). */
    public function isTest(): bool;
}
