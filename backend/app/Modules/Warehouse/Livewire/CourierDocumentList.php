<?php

namespace App\Modules\Warehouse\Livewire;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Warehouse\Services\CourierDocuments;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Kuryer Sənədi list (spec §5.5): courier, date, parcel count; each opens a printable sheet. */
#[Title('Kuryer Sənədi')]
class CourierDocumentList extends Component
{
    use WithPagination;

    #[Url(as: 'courier', except: '')]
    public string $courierId = '';

    public function mount(): void
    {
        Gate::authorize('deliveryman_document_read');
    }

    public function updatedCourierId(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('courierId');
        $this->resetPage();
    }

    public function render()
    {
        $couriers = Courier::query()->with('user:id,name')->get();

        return view('warehouse::courier-documents', [
            'documents' => CourierDocuments::list($this->courierId === '' ? null : (int) $this->courierId)->paginate(50),
            'couriers' => $couriers->sortBy('user.name'),
            'names' => $couriers->mapWithKeys(fn ($c) => [$c->id => $c->user->name]),
        ]);
    }
}
