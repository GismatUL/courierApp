<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderTracking;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/**
 * The tracking page. Anyone with the tracking id (e.g. the recipient, from a shared link) sees the status,
 * the steps, the estimate, the route addresses and the courier's first name and vehicle. Names, phones,
 * notes, cash amounts, the price and the delivery proof are added only for the order's own client.
 */
class TrackingResource extends ApiResource
{
    public function __construct(Order $order, private readonly bool $owner)
    {
        parent::__construct($order);
    }

    public function toArray(Request $request): array
    {
        /** @var Order $order */
        $order = $this->resource;
        $tracking = app(OrderTracking::class);
        $active = in_array($order->status, [OrderStatus::Assigned, OrderStatus::PickedUp], true);
        $courier = $order->courier;
        $name = (string) $courier?->user?->name;

        return [
            'tracking_id' => $order->tracking_id,
            'is_owner' => $this->owner,
            'status' => ['code' => $order->status->value, 'label' => $order->status->label()],
            'vehicle' => $order->vehicle->value,
            'steps' => $tracking->steps($order),
            'eta' => $tracking->eta($order),
            'stops' => $order->stops->map(fn ($s) => [
                'position' => $s->position,
                'kind' => $s->kind,
                'address' => $s->address,
                ...($this->owner ? $s->only(['time_window', 'contact_name', 'contact_phone', 'entrance', 'note', 'cash_amount']) : []),
            ])->all(),
            'courier' => $courier && $order->status !== OrderStatus::Searching ? [
                'name' => $this->owner ? $name : strtok($name, ' '),
                'car_type' => $courier->car_type?->label(),
                'car_number' => $this->owner ? $courier->car_number : null,
                'phone' => $this->owner && $active && $courier->user?->mobile ? '+'.ltrim($courier->user->mobile, '+') : null,
                ...$tracking->courierFigures($courier->id),
            ] : null,
            'delivered' => $order->status === OrderStatus::Delivered ? [
                'at' => $order->delivered_at?->timezone('Asia/Baku')->toIso8601String(),
                'received_by' => $this->owner ? $order->received_by : null,
                'has_photo' => $this->owner && $order->proof_photo_path !== null,
            ] : null,
            'cancel_reason' => $this->owner ? $order->cancel_reason : null,
            'total' => $this->owner ? $order->total : null,
            'payment_method' => $this->owner ? $order->payment_method : null,
            'payment_status' => $this->owner ? $order->payment_status : null,
            'can_pay' => $this->owner && $order->payment_status === 'pending' && $order->status !== OrderStatus::Cancelled,
            'rating' => $this->owner && $order->rating ? ['stars' => $order->rating->stars, 'comment' => $order->rating->comment] : null,
            'can_rate' => $this->owner && $order->status === OrderStatus::Delivered && ! $order->rating,
        ];
    }
}
