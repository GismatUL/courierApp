<?php

namespace App\Modules\Orders\Enums;

/** Life of an on-demand order. The arrows are the only allowed changes (OrderWorkflow enforces them). */
enum OrderStatus: string
{
    case Searching = 'searching';   // placed, no courier yet
    case Assigned = 'assigned';     // courier on the way to the pickup
    case PickedUp = 'picked_up';    // parcel with the courier
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Searching => 'Kuryer axtarılır',
            self::Assigned => 'Kuryer təyin edildi',
            self::PickedUp => 'Yoldadır',
            self::Delivered => 'Çatdırılıb',
            self::Cancelled => 'Ləğv edilib',
        };
    }

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::Searching => [self::Assigned, self::Cancelled],
            self::Assigned => [self::PickedUp, self::Searching, self::Cancelled],
            self::PickedUp => [self::Delivered, self::Cancelled],
            self::Delivered, self::Cancelled => [],
        };
    }

    public function canMoveTo(self $status): bool
    {
        return in_array($status, $this->next(), true);
    }

    /** The client may cancel until the courier has the parcel. */
    public function cancellableByClient(): bool
    {
        return in_array($this, [self::Searching, self::Assigned], true);
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Delivered, self::Cancelled], true);
    }

    /** Badge colours for the admin. */
    public function badge(): string
    {
        return match ($this) {
            self::Searching => 'bg-amber-50 text-amber-700',
            self::Assigned, self::PickedUp => 'bg-sky-50 text-sky-700',
            self::Delivered => 'bg-emerald-50 text-emerald-700',
            self::Cancelled => 'bg-surface text-muted',
        };
    }
}
