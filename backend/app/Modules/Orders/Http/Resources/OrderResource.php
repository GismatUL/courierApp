<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/** An order as its client sees it. Times: ISO-8601 in Asia/Baku (spec §12.2). */
class OrderResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        /** @var Order $order */
        $order = $this->resource;
        $time = fn ($t) => $t?->timezone('Asia/Baku')->toIso8601String();

        return [
            'tracking_id' => $order->tracking_id,
            'status' => ['code' => $order->status->value, 'label' => $order->status->label()],
            'can_cancel' => $order->status->cancellableByClient(),
            'vehicle' => $order->vehicle->value,
            'mode' => $order->mode,
            'weight' => $order->weight,
            'contents' => $order->contents,
            'fragile' => (bool) $order->fragile,
            'oversize' => (bool) $order->oversize,
            'declared_value' => $order->declared_value,
            'extras' => $order->extras,
            'distance_km' => (float) $order->distance_km,
            'lines' => $order->price_lines,
            'total' => $order->total,
            'currency' => 'AZN',
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'can_pay' => $order->payment_status === 'pending' && $order->status !== OrderStatus::Cancelled,
            'stops' => $order->stops->map(fn ($s) => [
                'position' => $s->position,
                'kind' => $s->kind,
                ...$s->only(['address', 'time_window', 'contact_name', 'contact_phone', 'entrance', 'note', 'cash_amount']),
                'contactless' => (bool) $s->contactless,
            ])->all(),
            // Name and vehicle only; the courier's phone and live position come with tracking (step 6).
            'courier' => $order->courier ? [
                'name' => $order->courier->user?->name,
                'car_type' => $order->courier->car_type?->label(),
            ] : null,
            'cancel_reason' => $order->cancel_reason,
            'created_at' => $time($order->created_at),
            'assigned_at' => $time($order->assigned_at),
            'picked_up_at' => $time($order->picked_up_at),
            'delivered_at' => $time($order->delivered_at),
            'cancelled_at' => $time($order->cancelled_at),
        ];
    }
}
