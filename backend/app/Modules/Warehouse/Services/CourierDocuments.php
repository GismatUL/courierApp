<?php

namespace App\Modules\Warehouse\Services;

use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Models\ParcelEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Kuryer Sənədi (spec §5.5): the courier's daily handover sheet. It is not stored; it is read from the parcel
 * log, so it always matches it: one document per courier per day (Asia/Baku) on which parcels were handed to
 * that courier for delivery ("assign_delivery", or "change_courier" to them) and the handover was not undone.
 */
class CourierDocuments
{
    private const ACTIONS = ['assign_delivery', 'change_courier'];

    private const DAY = "(parcel_events.created_at at time zone 'UTC' at time zone 'Asia/Baku')::date";

    public static function list(?int $courierId): Builder
    {
        return ParcelEvent::query()
            ->whereIn('action', self::ACTIONS)->where('reverted', false)->whereNotNull('delivery_man_id')
            ->when($courierId, fn ($q) => $q->where('delivery_man_id', $courierId))
            ->selectRaw('delivery_man_id, '.self::DAY.' as day, count(distinct parcel_id) as parcels')
            ->groupByRaw('delivery_man_id, '.self::DAY)
            ->orderByDesc('day')->orderBy('delivery_man_id');
    }

    /** @return Collection<int, Parcel> the parcels of one document, in handover order */
    public static function parcels(int $courierId, string $day): Collection
    {
        $ids = ParcelEvent::query()
            ->whereIn('action', self::ACTIONS)->where('reverted', false)->where('delivery_man_id', $courierId)
            ->whereRaw(self::DAY.' = ?', [$day])
            ->orderBy('id')->pluck('parcel_id')->unique()->values();

        $parcels = Parcel::with('zone:id,name')->whereIn('id', $ids)->get()->keyBy('id');

        return $ids->map(fn ($id) => $parcels[$id])->values();
    }
}
