<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderWorkflow;
use App\Shared\Http\PrivateFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin: an order's delivery photo, after the route's website_order_read check. */
class OrderProofController
{
    public function __invoke(Order $order): StreamedResponse
    {
        return PrivateFile::response(OrderWorkflow::PROOF_DISK, $order->proof_photo_path, "teslim-{$order->tracking_id}");
    }
}
