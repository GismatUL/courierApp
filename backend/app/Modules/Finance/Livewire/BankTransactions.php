<?php

namespace App\Modules\Finance\Livewire;

use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Services\TransactionFilters;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Bank əməliyyatları (spec §8.4): the automatic journal, read only, with Excel export. */
#[Title('Bank əməliyyatları')]
class BankTransactions extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $account = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('from', 'to', 'type', 'account');
        $this->resetPage();
    }

    public function render()
    {
        $filters = ['from' => $this->from, 'to' => $this->to, 'type' => $this->type, 'account' => $this->account];

        return view('finance::bank-transactions', [
            'transactions' => TransactionFilters::apply($filters)
                ->with(['account', 'hub:id,name', 'courier.user:id,name', 'merchant:id,business_name'])
                ->orderByDesc('id')
                ->paginate(50),
            'totals' => TransactionFilters::apply($filters)->selectRaw('type, sum(amount) as amount')->groupBy('type')->pluck('amount', 'type'),
            'types' => TransactionType::cases(),
            'accounts' => Account::query()->orderBy('holder_name')->get(),
            'exportUrl' => route('admin.bank-transactions.export', array_filter($filters)),
        ]);
    }
}
