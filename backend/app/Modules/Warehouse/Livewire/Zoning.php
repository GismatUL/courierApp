<?php

namespace App\Modules\Warehouse\Livewire;

use App\Modules\Network\Models\Zone;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Services\ParcelWorkflow;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Zonalama (spec §5.3): parcels not yet with a delivery courier, re-zoned one at a time by scanning
 * (zone + tracking code, Enter) or in bulk from the selected rows. "Send Location SMS" needs the public
 * address-confirmation page (spec §11.2) and comes with it.
 */
#[Title('Zonalama')]
class Zoning extends Component
{
    use Toasts, WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'zone', except: '')]
    public string $filterZoneId = '';

    public string $zoneId = '';

    public string $scan = '';

    /** @var list<int|string> */
    public array $selected = [];

    public bool $bulkOpen = false;

    public string $bulkZoneId = '';

    public function mount(): void
    {
        Gate::authorize('deliveryman_panel_read');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'filterZoneId'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'filterZoneId');
        $this->resetPage();
    }

    public function zoneOne(ParcelWorkflow $workflow): void
    {
        Gate::authorize('deliveryman_panel_read');
        $code = strtoupper(trim($this->scan));
        $this->scan = '';

        try {
            $zone = Zone::find((int) $this->zoneId) ?? throw ValidationException::withMessages(['zone' => 'Əvvəlcə zona seçin.']);
            $parcel = Parcel::where('tracking_id', $code)->first() ?? throw ValidationException::withMessages(['tracking_id' => "{$code}: paket tapılmadı."]);
            $workflow->rezone($parcel, $zone, auth()->id());
        } catch (ValidationException $e) {
            $this->dispatch('scan-result', ok: false);
            $this->toast(collect($e->errors())->flatten()->first(), 'error');

            return;
        }

        $this->dispatch('scan-result', ok: true);
        $this->toast("{$code} → {$zone->name}");
    }

    public function zoneSelected(ParcelWorkflow $workflow): void
    {
        Gate::authorize('deliveryman_panel_read');
        $this->validate(['bulkZoneId' => ['required', 'integer', 'exists:zones,id'], 'selected' => ['required', 'array', 'min:1']], [], ['bulkZoneId' => 'Zona', 'selected' => 'Paketlər']);
        $zone = Zone::findOrFail((int) $this->bulkZoneId);
        $failed = [];

        foreach (Parcel::whereIn('id', array_map('intval', $this->selected))->get() as $parcel) {
            try {
                $workflow->rezone($parcel, $zone, auth()->id());
            } catch (ValidationException $e) {
                $failed[] = collect($e->errors())->flatten()->first();
            }
        }

        $done = count($this->selected) - count($failed);
        $this->selected = [];
        $this->bulkOpen = false;
        $this->toast("{$done} paket zonalandı.".($failed ? ' Alınmadı: '.implode(' ', $failed) : ''), $failed ? 'error' : 'success');
    }

    #[On('parcels-updated')]
    public function refreshList(): void {}

    public function render()
    {
        return view('warehouse::zoning', [
            'zones' => Zone::query()->where('status', true)->orderBy('name')->get(['id', 'name']),
            'parcels' => Parcel::query()
                ->whereIn('status', ParcelWorkflow::ZONABLE)
                ->when($this->filterZoneId !== '', fn ($q) => $q->where('zone_id', (int) $this->filterZoneId))
                ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->whereLike('tracking_id', '%'.trim($this->search).'%')->orWhereLike('customer_address', '%'.trim($this->search).'%')))
                ->with(['merchant:id,business_name', 'zone:id,name', 'packageType:id,name'])
                ->orderByDesc('id')
                ->paginate(100),
        ]);
    }
}
