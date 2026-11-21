<?php

namespace App\Modules\Website\Livewire;

use App\Modules\Website\Enums\InquiryStatus;
use App\Modules\Website\Enums\MonthlyVolume;
use App\Modules\Website\Livewire\Forms\BusinessLeadForm;
use App\Modules\Website\Models\BusinessLead;
use App\Shared\Livewire\Concerns\ConfirmsDeletion;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\ManagesFormModal;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** "Sizinlə əlaqə saxlayaq" requests from the website; staff call back and record the outcome. */
#[Title('Biznes müraciətləri')]
class BusinessLeads extends Component
{
    use ConfirmsDeletion, HasAbilities, ManagesFormModal, Toasts, WithPagination;

    public BusinessLeadForm $form;

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $volume = '';

    #[Url(except: '')]
    public string $search = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'volume', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('status', 'volume', 'search');
        $this->resetPage();
    }

    protected function abilities(): array
    {
        return ['update' => 'business_lead_update', 'delete' => 'business_lead_delete'];
    }

    protected function deletableQuery(): Builder
    {
        return BusinessLead::query();
    }

    public function render()
    {
        return view('website::business-leads', [
            'leads' => BusinessLead::query()
                ->with('handler:id,name')
                ->when(InquiryStatus::tryFrom($this->status), fn ($q, $status) => $q->where('status', $status))
                ->when(MonthlyVolume::tryFrom($this->volume), fn ($q, $volume) => $q->where('monthly_volume', $volume))
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->whereLike('name', "%{$this->search}%")
                    ->orWhereLike('company', "%{$this->search}%")
                    ->orWhereLike('phone', "%{$this->search}%")))
                ->latest('id')
                ->paginate(20),
            'statuses' => InquiryStatus::cases(),
            'volumes' => MonthlyVolume::cases(),
        ]);
    }
}
