<?php

namespace App\Modules\Finance\Livewire;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Enums\Gateway;
use App\Modules\Finance\Livewire\Forms\AccountForm;
use App\Modules\Finance\Models\Account;
use App\Shared\Livewire\Concerns\ConfirmsDeletion;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\ManagesFormModal;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Hesablar (spec §8.1): # · Hesab məlumatları · Cari balans · Status; filter by account. */
#[Title('Hesablar')]
class Accounts extends Component
{
    use ConfirmsDeletion, HasAbilities, ManagesFormModal, Toasts, WithPagination;

    public AccountForm $form;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    protected function abilities(): array
    {
        return ['create' => 'account_create', 'update' => 'account_update', 'delete' => 'account_delete'];
    }

    protected function deletableQuery(): Builder
    {
        return Account::query();
    }

    public function render()
    {
        return view('finance::accounts', [
            'accounts' => Account::query()->with('user:id,name')
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->whereLike('holder_name', "%{$this->search}%")->orWhereLike('account_no', "%{$this->search}%")))
                ->orderBy('id')
                ->paginate(20),
            'total' => Account::query()->where('status', true)->sum('balance'),
            'gateways' => Gateway::cases(),
            'banks' => Gateway::BANKS,
            'users' => $this->showForm && $this->form->type === 'user'
                ? User::query()->where('panel_access', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }
}
