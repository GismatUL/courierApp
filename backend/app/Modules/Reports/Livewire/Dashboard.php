<?php

namespace App\Modules\Reports\Livewire;

use App\Modules\Access\Models\User;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Parcels\Enums\ParcelStatus;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Warehouse\Services\PanelTabs;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Spec §2.3: totals of the parcels by the Courier Panel's tab statuses, website orders and staff. Each card follows
 * its total_* permission of the matrix (Super Admin sees all); charts are added with the Reports module.
 */
#[Title('İdarə Paneli')]
class Dashboard extends Component
{
    public function render()
    {
        $byStatus = fn (array $statuses) => Parcel::query()->whereIn('status', array_map(fn (ParcelStatus $s) => $s->value, $statuses))->count();

        $cards = [
            ['label' => 'Paketlər', 'permission' => 'total_parcel', 'value' => fn () => Parcel::count()],
            ['label' => 'Gözləyir', 'permission' => 'total_parcels_pending', 'value' => fn () => $byStatus(PanelTabs::get('parcels')['statuses'])],
            ['label' => 'Kuryerdədir', 'permission' => 'total_deliveryman_assigned', 'value' => fn () => $byStatus(PanelTabs::get('assigned')['statuses'])],
            ['label' => 'Çatdırılmış', 'permission' => 'total_parcels_deliverd', 'value' => fn () => $byStatus(PanelTabs::get('delivered')['statuses'])],
            ['label' => 'Qaytarılan', 'permission' => 'total_parcel', 'value' => fn () => $byStatus(PanelTabs::get('returned')['statuses'])],
            ['label' => 'Sayt sifarişləri (aktiv)', 'permission' => 'website_order_read', 'value' => fn () => Order::query()->whereIn('status', [OrderStatus::Searching, OrderStatus::Assigned, OrderStatus::PickedUp])->count()],
            ['label' => 'İstifadəçi', 'permission' => 'total_user', 'value' => fn () => User::count()],
        ];

        $visible = array_values(array_filter($cards, fn ($c) => Gate::allows($c['permission'])));

        return view('reports::dashboard', [
            'cards' => array_map(fn ($c) => ['label' => $c['label'], 'value' => ($c['value'])()], $visible),
        ]);
    }
}
