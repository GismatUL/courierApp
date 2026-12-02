<?php

namespace App\Modules\Warehouse\Services;

use App\Modules\Parcels\Enums\ParcelStatus as S;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Services\ParcelFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * The parcel tabs of the Courier Panel (spec §5): which statuses each shows, which date its date filter
 * uses and which permission opens it. The list page and its Excel export both build their query here.
 */
class PanelTabs
{
    /** @return array<string, array{label: string, statuses: list<S>, date: string, dateLabel: string, permission: string, shelved?: bool}> */
    public static function all(): array
    {
        return [
            'parcels' => ['label' => 'Paketlər', 'statuses' => [S::Pending, S::PickupAssigned], 'date' => 'status_updated_at', 'dateLabel' => 'Yenilənmə tarixi', 'permission' => 'deliveryman_panel_read'],
            'assigned' => ['label' => 'Kuryerdədir', 'statuses' => [S::DeliverymanAssigned, S::OutForDelivery], 'date' => 'status_updated_at', 'dateLabel' => 'Yenilənmə tarixi', 'permission' => 'deliveryman_panel_read'],
            'delivered' => ['label' => 'Çatdırıldı', 'statuses' => [S::Delivered, S::PartialDelivered], 'date' => 'delivered_at', 'dateLabel' => 'Çatdırılma tarixi', 'permission' => 'deliveryman_panel_read'],
            'returned' => ['label' => 'Qaytarıldı', 'statuses' => [S::ReturnToCourier, S::ReturnAssignedToMerchant, S::ReturnAssignedRescheduled, S::ReturnReceivedByMerchant, S::ReturnedToMerchant], 'date' => 'status_updated_at', 'dateLabel' => 'Qaytarılma tarixi', 'permission' => 'deliveryman_panel_read'],
            'lost' => ['label' => 'İtirilmiş', 'statuses' => [S::Lost], 'date' => 'status_updated_at', 'dateLabel' => 'İtirilmə tarixi', 'permission' => 'deliveryman_panel_read'],
            'warehouse' => ['label' => 'Anbar', 'statuses' => [S::ReceivedWarehouse, S::ReceivedByHub], 'date' => 'status_updated_at', 'dateLabel' => 'Yenilənmə tarixi', 'permission' => 'deliveryman_panel_read'],
            'sorted' => ['label' => 'Sıralanmış paketlər', 'statuses' => [S::ReceivedWarehouse, S::ReceivedByHub], 'date' => 'status_updated_at', 'dateLabel' => 'Yenilənmə tarixi', 'permission' => 'sorted_packages', 'shelved' => true],
        ];
    }

    /** @return array{label: string, statuses: list<S>, date: string, dateLabel: string, permission: string, shelved?: bool} */
    public static function get(string $tab): array
    {
        return self::all()[$tab] ?? abort(404);
    }

    /**
     * @param  array<string, mixed>  $f  q, courier, status (one of the tab's), date (Y-m-d, Asia/Baku)
     */
    public static function query(string $tab, array $f): Builder
    {
        $definition = self::get($tab);
        $allowed = array_map(fn (S $s) => $s->value, $definition['statuses']);
        $status = (int) ($f['status'] ?? 0);
        $date = is_string($f['date'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date']) ? $f['date'] : null;

        return ParcelFilters::apply([
            'q' => $f['q'] ?? '',
            'courier' => $f['courier'] ?? '',
            'statuses' => in_array($status, $allowed, true) ? [$status] : $allowed,
        ])
            ->when($definition['shelved'] ?? false, fn (Builder $q) => $q->whereNotNull('shelf_id'))
            ->when($date, fn (Builder $q) => $q->whereBetween($definition['date'], [
                Carbon::parse($date, 'Asia/Baku')->startOfDay()->utc(),
                Carbon::parse($date, 'Asia/Baku')->endOfDay()->utc(),
            ]));
    }
}
