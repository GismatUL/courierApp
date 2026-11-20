<?php

namespace App\Modules\Warehouse\Livewire;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Network\Models\Shelf;
use App\Modules\Network\Models\Zone;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Services\ParcelWorkflow;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Qutular tab (spec §5.2): the boxes of one zone with their parcel counts; "Paketi qutuya əlavə et" by scanning
 * the box code and then parcels (Enter); "Təyin Et" hands the chosen parcels of a box to a delivery courier.
 */
#[Title('Qutular')]
class Boxes extends Component
{
    use Toasts;

    #[Url(as: 'zone', except: '')]
    public string $zoneId = '';

    public string $shelfCode = '';

    public string $scan = '';

    public bool $transfer = false;

    public bool $assigning = false;

    #[Locked]
    public ?int $assignShelfId = null;

    /** @var list<int|string> */
    public array $assignIds = [];

    public string $courierId = '';

    /** @var array<string, string> */
    public array $failed = [];

    public function mount(): void
    {
        Gate::authorize('deliveryman_panel_read');
    }

    public function resetFilters(): void
    {
        $this->reset('zoneId');
    }

    public function accept(ParcelWorkflow $workflow): void
    {
        Gate::authorize('parcel_shelf');
        $code = strtoupper(trim($this->scan));
        $this->scan = '';

        try {
            $shelf = Shelf::whereRaw('upper(code) = ?', [strtoupper(trim($this->shelfCode))])->first()
                ?? throw ValidationException::withMessages(['tracking_id' => 'Qutu kodu tapılmadı.']);
            $parcel = Parcel::where('tracking_id', $code)->first()
                ?? throw ValidationException::withMessages(['tracking_id' => "{$code}: paket tapılmadı."]);
            $event = $workflow->shelve($parcel, $shelf, $this->transfer, auth()->id());
        } catch (ValidationException $e) {
            $this->dispatch('scan-result', ok: false);
            $this->toast(collect($e->errors())->flatten()->first(), 'error');

            return;
        }

        $this->dispatch('scan-result', ok: true);
        ($event->meta['zone_mismatch'] ?? false)
            ? $this->toast("{$code} \"{$shelf->name}\" qutusuna qoyuldu, amma paketin zonası qutunun zonası ilə uyğun deyil.", 'error')
            : $this->toast("{$code} → {$shelf->name}");
    }

    public function openAssign(int $shelfId): void
    {
        Gate::authorize('shelf_assing');
        $this->assignShelfId = Shelf::findOrFail($shelfId)->id;
        $this->assignIds = Parcel::where('shelf_id', $shelfId)->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->reset('courierId', 'failed');
        $this->resetValidation();
        $this->assigning = true;
    }

    /** Spec §5.2 POST /admin/parcel-to-assing: only parcels that are in this box can be assigned from it. */
    public function assign(ParcelWorkflow $workflow): void
    {
        Gate::authorize('shelf_assing');
        $this->validate(['courierId' => ['required', 'integer'], 'assignIds' => ['required', 'array', 'min:1']], [], ['courierId' => 'Kuryer', 'assignIds' => 'Paketlər']);

        $codes = Parcel::where('shelf_id', $this->assignShelfId)->whereIn('id', array_map('intval', $this->assignIds))->pluck('tracking_id')->all();
        $result = $workflow->bulk($codes, 'assign_delivery', ['delivery_man_id' => (int) $this->courierId], auth()->id());
        $this->failed = $result['failed'];

        $this->toast(count($result['done']).' paket kuryerə təyin edildi'.($result['failed'] ? ', '.count($result['failed']).' alınmadı.' : '.'), $result['failed'] ? 'error' : 'success');
        if (! $result['failed']) {
            $this->assigning = false;
        }
    }

    public function render()
    {
        $assignShelf = $this->assigning && $this->assignShelfId ? Shelf::find($this->assignShelfId) : null;

        return view('warehouse::boxes', [
            'zones' => Zone::query()->orderBy('name')->get(['id', 'name']),
            'shelves' => $this->zoneId === '' ? collect() : Shelf::query()
                ->where('zone_id', (int) $this->zoneId)->with('zone:id,name')->withCount('parcels')->orderBy('code')->get(),
            'assignShelf' => $assignShelf,
            'assignParcels' => $assignShelf ? Parcel::where('shelf_id', $assignShelf->id)->with('zone:id,name')->orderBy('id')->get() : collect(),
            'couriers' => $assignShelf ? Courier::query()->with('user:id,name')->whereHas('user', fn ($q) => $q->where('status', true))->get()->sortBy('user.name') : collect(),
        ]);
    }
}
