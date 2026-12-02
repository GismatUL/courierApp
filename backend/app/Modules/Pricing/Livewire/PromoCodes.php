<?php

namespace App\Modules\Pricing\Livewire;

use App\Modules\Pricing\Enums\PromoType;
use App\Modules\Pricing\Livewire\Forms\PromoCodeForm;
use App\Modules\Pricing\Models\PromoCode;
use App\Shared\Livewire\Concerns\ConfirmsDeletion;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\ManagesFormModal;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Website promo codes; the order form checks them through POST /api/v1/quote. */
#[Title('Promokodlar')]
class PromoCodes extends Component
{
    use ConfirmsDeletion, HasAbilities, ManagesFormModal, Toasts, WithPagination;

    public PromoCodeForm $form;

    #[Url(except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search');
        $this->resetPage();
    }

    protected function abilities(): array
    {
        return ['create' => 'promo_code_create', 'update' => 'promo_code_update', 'delete' => 'promo_code_delete'];
    }

    protected function deletableQuery(): Builder
    {
        return PromoCode::query();
    }

    public function render()
    {
        return view('pricing::promo-codes', [
            'promos' => PromoCode::query()
                ->when($this->search !== '', fn ($q) => $q->whereLike('code', '%'.mb_strtoupper($this->search).'%'))
                ->latest('id')
                ->paginate(20),
            'types' => PromoType::cases(),
        ]);
    }
}
