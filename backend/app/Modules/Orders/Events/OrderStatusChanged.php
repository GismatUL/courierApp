<?php

namespace App\Modules\Orders\Events;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired after every committed status change (also on placement: from null to Searching). Side effects in
 * other modules (courier cash, ledger, SMS, live tracking) listen to this instead of being called directly.
 */
class OrderStatusChanged
{
    use Dispatchable;

    public function __construct(
        public readonly Order $order,
        public readonly ?OrderStatus $from,
        public readonly OrderStatus $to,
    ) {}
}
