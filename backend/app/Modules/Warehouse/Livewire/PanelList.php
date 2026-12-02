<?php

namespace App\Modules\Warehouse\Livewire;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Network\Models\Hub;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Services\ParcelWorkflow;
use App\Modules\Warehouse\Services\PanelTabs;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * One Courier Panel parcel tab (spec §5): Paketlər, Kuryerdədir, Çatdırıldı, Qaytarıldı, İtirilmiş, Anbar,
 * Sıralanmış paketlər. The tab comes from the route defaults. "Anbar" and "İtirilmiş" have a scan field
 * (Enter = submit) that accepts a parcel into the warehouse / marks it lost; "Kuryerdədir" rows open the
 * status dialog for one fixed action (spec §5.1).
 */
class PanelList extends Component
{
    use Toasts, WithPagination;

    public const PER_PAGE = [50, 100, 300, 500, 1000];

    #[Locked]
    public string $tab = 'parcels';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $date = '';

    #[Url(as: 'courier', except: '')]
    public string $courierId = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'per_page', except: 50)]
    public int $perPage = 50;

    public string $scan = '';

    public string $hubId = '';

    public function mount(string $tab): void
    {
        Gate::authorize(PanelTabs::get($tab)['permission']);
        $this->tab = $tab;
        $this->hubId = (string) (Hub::where('status', true)->orderBy('id')->value('id') ?? '');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'date', 'courierId', 'status', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'date', 'courierId', 'status', 'perPage');
        $this->resetPage();
    }

    #[On('parcels-updated')]
    public function refreshList(): void {}

    /** Anbar: accept into the chosen hub's warehouse (spec §5 /admin/accept/order/warehouse). İtirilmiş: mark lost. */
    public function submitScan(ParcelWorkflow $workflow): void
    {
        Gate::authorize(PanelTabs::get($this->tab)['permission']);
        abort_unless(in_array($this->tab, ['warehouse', 'lost'], true), 404);

        $code = strtoupper(trim($this->scan));
        $this->scan = '';
        $parcel = $code === '' ? null : Parcel::where('tracking_id', $code)->first();

        try {
            if ($parcel === null) {
                throw ValidationException::withMessages(['scan' => "{$code}: paket tapılmadı."]);
            }

            $this->tab === 'warehouse'
                ? $workflow->apply($parcel, 'received_warehouse', ['hub_id' => $this->hubId === '' ? null : (int) $this->hubId], auth()->id())
                : $workflow->apply($parcel, 'mark_lost', [], auth()->id());
        } catch (ValidationException $e) {
            $this->dispatch('scan-result', ok: false);
            $this->toast(collect($e->errors())->flatten()->first(), 'error');

            return;
        }

        $this->dispatch('scan-result', ok: true);
        $this->toast($code.($this->tab === 'warehouse' ? ': anbara qəbul edildi.' : ': itirilmiş kimi qeyd edildi.'));
    }

    /** @return array<string, string> */
    private function filters(): array
    {
        return ['q' => $this->search, 'date' => $this->date, 'courier' => $this->courierId, 'status' => $this->status];
    }

    public function render()
    {
        $definition = PanelTabs::get($this->tab);
        $perPage = in_array($this->perPage, self::PER_PAGE, true) ? $this->perPage : 50;

        return view('warehouse::panel-list', [
            'definition' => $definition,
            'parcels' => PanelTabs::query($this->tab, $this->filters())
                ->with(['merchant:id,business_name', 'zone:id,name', 'deliveryMan.user:id,name', 'pickupman.user:id,name', 'rejectReason:id,name', 'shelf:id,name,code', 'creator:id,name'])
                ->orderByDesc('status_updated_at')->orderByDesc('id')
                ->paginate($perPage),
            'couriers' => Courier::query()->with('user:id,name')->get()->sortBy('user.name'),
            'hubs' => $this->tab === 'warehouse' ? Hub::where('status', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'exportUrl' => route('admin.panel.export', ['tab' => $this->tab] + array_filter($this->filters())),
        ])->title($definition['label']);
    }
}
