<?php

namespace App\Modules\Warehouse\Livewire;

use App\Modules\Network\Models\Shelf;
use App\Modules\Parcels\Models\Parcel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Parcels in one box (spec §5.2 "Bax" /admin/view/box/orders/{id}), with the address-confirmation filter. */
class BoxParcels extends Component
{
    use WithPagination;

    #[Locked]
    public int $shelfId;

    /** 1 = the customer confirmed the address on the map, 2 = not yet (spec §5.2, §11.2). */
    #[Url(as: 'map_status', except: '')]
    public string $mapStatus = '';

    public function mount(Shelf $shelf): void
    {
        Gate::authorize('deliveryman_panel_read');
        $this->shelfId = $shelf->id;
    }

    public function updatedMapStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('mapStatus');
        $this->resetPage();
    }

    public static function query(int $shelfId, string $mapStatus): Builder
    {
        return Parcel::query()->where('shelf_id', $shelfId)
            ->when(in_array($mapStatus, ['1', '2'], true), fn ($q) => $q->where('map_status', (int) $mapStatus));
    }

    public function render()
    {
        $shelf = Shelf::with('zone:id,name')->findOrFail($this->shelfId);

        return view('warehouse::box-parcels', [
            'shelf' => $shelf,
            'parcels' => self::query($shelf->id, $this->mapStatus)->with(['merchant:id,business_name', 'zone:id,name'])->orderBy('id')->paginate(100),
        ])->title("Qutu: {$shelf->name}");
    }
}
