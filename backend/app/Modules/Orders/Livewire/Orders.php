<?php

namespace App\Modules\Orders\Livewire;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Website\Enums\Vehicle;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Dispatch list of website orders; oldest waiting orders first when filtering by "searching". */
#[Title('Sayt sifarişləri')]
class Orders extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $vehicle = '';

    #[Url(except: '')]
    public string $date = '';

    #[Url(except: '')]
    public string $search = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'vehicle', 'date', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('status', 'vehicle', 'date', 'search');
        $this->resetPage();
    }

    public function render()
    {
        $status = OrderStatus::tryFrom($this->status);
        $day = rescue(fn () => $this->date !== '' ? CarbonImmutable::parse($this->date, 'Asia/Baku')->startOfDay() : null, null, false);

        return view('orders::orders', [
            'orders' => Order::query()
                ->with(['client:id,name,phone', 'courier.user:id,name', 'stops'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when(Vehicle::tryFrom($this->vehicle), fn ($q, $v) => $q->where('vehicle', $v))
                ->when($day, fn ($q) => $q->whereBetween('created_at', [$day->utc(), $day->endOfDay()->utc()]))
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->search($this->search)
                    ->orWhereHas('client', fn ($c) => $c->whereLike('phone', "%{$this->search}%")->orWhereLike('name', "%{$this->search}%"))))
                ->when($status === OrderStatus::Searching, fn ($q) => $q->oldest('id'), fn ($q) => $q->latest('id'))
                ->paginate(25),
            'statuses' => OrderStatus::cases(),
            'vehicles' => Vehicle::cases(),
            'waiting' => Order::query()->where('status', OrderStatus::Searching)->count(),
        ]);
    }
}
