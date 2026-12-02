<?php

namespace App\Modules\Website\Livewire;

use App\Modules\Website\Enums\InquiryStatus;
use App\Modules\Website\Enums\Vehicle;
use App\Modules\Website\Livewire\Forms\CourierApplicationForm;
use App\Modules\Website\Models\City;
use App\Modules\Website\Models\CourierApplication;
use App\Shared\Livewire\Concerns\ConfirmsDeletion;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\ManagesFormModal;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** "Kuryer qeydiyyatı" from the website; an accepted applicant is then added under Kuryerlər. */
#[Title('Kuryer müraciətləri')]
class CourierApplications extends Component
{
    use ConfirmsDeletion, HasAbilities, ManagesFormModal, Toasts, WithPagination;

    public CourierApplicationForm $form;

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'city', except: '')]
    public string $cityId = '';

    #[Url(except: '')]
    public string $vehicle = '';

    #[Url(except: '')]
    public string $search = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'cityId', 'vehicle', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('status', 'cityId', 'vehicle', 'search');
        $this->resetPage();
    }

    protected function abilities(): array
    {
        return ['update' => 'courier_application_update', 'delete' => 'courier_application_delete'];
    }

    protected function deletableQuery(): Builder
    {
        return CourierApplication::query();
    }

    public function render()
    {
        return view('website::courier-applications', [
            'applications' => CourierApplication::query()
                ->with(['city:id,name', 'handler:id,name'])
                ->when(InquiryStatus::tryFrom($this->status), fn ($q, $status) => $q->where('status', $status))
                ->when(ctype_digit($this->cityId), fn ($q) => $q->where('city_id', (int) $this->cityId))
                ->when(Vehicle::tryFrom($this->vehicle), fn ($q, $vehicle) => $q->where('vehicle', $vehicle))
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->whereLike('name', "%{$this->search}%")
                    ->orWhereLike('phone', "%{$this->search}%")))
                ->latest('id')
                ->paginate(20),
            'statuses' => InquiryStatus::cases(),
            'vehicles' => Vehicle::cases(),
            'cities' => City::query()->whereHas('courierApplications')->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
