<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderRating;
use Carbon\CarbonImmutable;

/**
 * What the tracking page shows: the four delivery steps with their times, an arrival estimate and the
 * courier's public figures. There is no live GPS yet (no courier app), so the estimate comes from the
 * route length at an assumed city speed and is labelled as an estimate.
 */
class OrderTracking
{
    /** Assumed average city speed: 3 minutes per km (20 km/h). */
    private const MINUTES_PER_KM = 3;

    /** Assumed time for an assigned courier to reach the pickup point. */
    private const MINUTES_TO_PICKUP = 10;

    /** @return list<array{code: string, label: string, at: ?string, state: string}> done | current | upcoming | cancelled */
    public function steps(Order $order): array
    {
        $steps = [
            [OrderStatus::Searching, __('Sifariş qəbul edildi'), $order->created_at],
            [OrderStatus::Assigned, __('Kuryer təyin edildi'), $order->assigned_at],
            [OrderStatus::PickedUp, __('Bağlama götürüldü'), $order->picked_up_at],
            [OrderStatus::Delivered, __('Çatdırıldı'), $order->delivered_at],
        ];
        $reached = array_search($order->status, array_column($steps, 0), true);
        $time = fn ($t) => $t?->timezone('Asia/Baku')->toIso8601String();

        $list = [];
        foreach ($steps as $i => [$status, $label, $at]) {
            $state = match (true) {
                $order->status === OrderStatus::Cancelled => $at ? 'done' : 'upcoming',
                $i < $reached || $order->status === OrderStatus::Delivered => 'done',
                $i === $reached => 'current',
                default => 'upcoming',
            };
            $list[] = ['code' => $status->value, 'label' => $label, 'at' => $time($at), 'state' => $state];
        }

        if ($order->status === OrderStatus::Cancelled) {
            $list = array_values(array_filter($list, fn ($s) => $s['state'] === 'done'));
            $list[] = ['code' => 'cancelled', 'label' => OrderStatus::Cancelled->label(), 'at' => $time($order->cancelled_at), 'state' => 'cancelled'];
        }

        return $list;
    }

    /** @return array{minutes: int, at: string}|null estimated arrival at the last stop, while a courier has the order */
    public function eta(Order $order, ?CarbonImmutable $now = null): ?array
    {
        $now ??= CarbonImmutable::now();
        $ride = (int) ceil((float) $order->distance_km * self::MINUTES_PER_KM);

        $arrival = match ($order->status) {
            OrderStatus::Assigned => CarbonImmutable::parse($order->assigned_at)->addMinutes(self::MINUTES_TO_PICKUP + $ride),
            OrderStatus::PickedUp => CarbonImmutable::parse($order->picked_up_at)->addMinutes($ride),
            default => null,
        };

        if ($arrival === null) {
            return null;
        }

        // Late against the estimate: keep showing a small figure rather than zero or a negative one.
        $minutes = max(1, (int) ceil($now->diffInMinutes($arrival, false)));

        return ['minutes' => $minutes, 'at' => $now->addMinutes($minutes)->timezone('Asia/Baku')->toIso8601String()];
    }

    /** @return array{rating: ?float, deliveries: int} */
    public function courierFigures(int $courierId): array
    {
        $avg = OrderRating::query()->where('delivery_man_id', $courierId)->avg('stars');

        return [
            'rating' => $avg !== null ? round((float) $avg, 1) : null,
            'deliveries' => Order::query()->where('delivery_man_id', $courierId)->where('status', OrderStatus::Delivered)->count(),
        ];
    }
}
