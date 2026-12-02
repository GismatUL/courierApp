<?php

namespace App\Modules\Clients\Events;

use App\Modules\Clients\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;

/** A card payment for an order went through (the Orders module marks the order paid). */
class PaymentSucceeded
{
    use Dispatchable;

    public function __construct(public readonly Payment $payment) {}
}
