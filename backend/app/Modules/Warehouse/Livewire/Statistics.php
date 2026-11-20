<?php

namespace App\Modules\Warehouse\Livewire;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Parcels\Models\ParcelProof;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Hesabatlar tab (spec §5, read only): what couriers collected per delivery — delivery fee, cash, POS and
 * card — with totals. The "Kuryer Maliyyə – Gəlirlər" block needs the Finance module (step 8).
 */
#[Title('Kuryer hesabatları')]
class Statistics extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $dateFrom = '';

    #[Url(except: '')]
    public string $dateTo = '';

    #[Url(as: 'courier', except: '')]
    public string $courierId = '';

    public function mount(): void
    {
        Gate::authorize('deliveryman_panel_read');
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('dateFrom', 'dateTo', 'courierId');
        $this->resetPage();
    }

    private function query(): Builder
    {
        $day = fn (string $value) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? Carbon::parse($value, 'Asia/Baku') : null;

        return ParcelProof::query()
            ->join('parcels', 'parcels.id', '=', 'parcel_proofs.parcel_id')
            ->when($this->courierId !== '', fn ($q) => $q->where('parcels.delivery_man_id', (int) $this->courierId))
            ->when($day($this->dateFrom), fn ($q, $from) => $q->where('parcel_proofs.created_at', '>=', $from->startOfDay()->utc()))
            ->when($day($this->dateTo), fn ($q, $to) => $q->where('parcel_proofs.created_at', '<=', $to->endOfDay()->utc()));
    }

    public function render()
    {
        return view('warehouse::statistics', [
            'rows' => $this->query()
                ->select('parcel_proofs.*', 'parcels.tracking_id', 'parcels.delivery_charge', 'parcels.parcel_count', 'parcels.delivery_man_id')
                ->orderByDesc('parcel_proofs.id')
                ->paginate(100),
            'totals' => $this->query()->selectRaw('count(*) as deliveries, coalesce(sum(parcels.delivery_charge * parcels.parcel_count), 0) as fees,
                coalesce(sum(cash_pay), 0) as cash, coalesce(sum(pos_pay), 0) as pos, coalesce(sum(card_pay), 0) as card')->toBase()->first(),
            'couriers' => Courier::query()->with('user:id,name')->get()->sortBy('user.name'),
            'names' => Courier::query()->with('user:id,name')->get()->mapWithKeys(fn ($c) => [$c->id => $c->user->name]),
        ]);
    }
}
