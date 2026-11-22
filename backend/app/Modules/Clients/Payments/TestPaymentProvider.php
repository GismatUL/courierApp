<?php

namespace App\Modules\Clients\Payments;

use App\Modules\Clients\Models\Payment;
use RuntimeException;

/**
 * Placeholder until a card gateway is chosen: no money moves. The "checkout" is the website's /payments/test
 * page, where the payer clicks success or failure (POST /payments/{uuid}/test-result).
 */
class TestPaymentProvider implements PaymentProvider
{
    public function __construct(private readonly string $returnUrl, bool $production)
    {
        if ($production) {
            throw new RuntimeException('The test payment provider must not run in production; set PAYMENT_PROVIDER.');
        }
    }

    public function name(): string
    {
        return 'test';
    }

    public function checkoutUrl(Payment $payment): string
    {
        return "{$this->returnUrl}/payments/test?payment={$payment->uuid}";
    }

    public function isTest(): bool
    {
        return true;
    }
}
