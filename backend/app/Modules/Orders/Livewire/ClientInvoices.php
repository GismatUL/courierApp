<?php

namespace App\Modules\Orders\Livewire;

use App\Modules\Orders\Models\ClientInvoice;
use App\Modules\Orders\Services\ClientInvoices as InvoiceService;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Monthly statements of business accounts (issued on the 1st by orders:issue-invoices, or here for a month). */
#[Title('Hesab-fakturalar')]
class ClientInvoices extends Component
{
    use HasAbilities, Toasts, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public string $month = '';

    public function mount(): void
    {
        $this->month = CarbonImmutable::now('Asia/Baku')->subMonthNoOverflow()->format('Y-m');
    }

    protected function abilities(): array
    {
        return ['create' => 'website_invoice_create'];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function issue(InvoiceService $invoices): void
    {
        $this->authorizeAction('create');
        $this->validate(['month' => ['required', 'date_format:Y-m', 'before_or_equal:'.now('Asia/Baku')->format('Y-m')]], attributes: ['month' => 'Ay']);

        $issued = $invoices->issueForMonth(CarbonImmutable::createFromFormat('!Y-m', $this->month, 'Asia/Baku'));
        $this->toast($issued->isEmpty() ? 'Bu ay üçün yeni hesab-faktura yoxdur.' : "{$issued->count()} hesab-faktura yaradıldı.");
    }

    public function render()
    {
        return view('orders::client-invoices', [
            'invoices' => ClientInvoice::query()
                ->with('client:id,name,phone')
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->whereLike('number', '%'.mb_strtoupper($this->search).'%')
                    ->orWhereHas('client', fn ($c) => $c->whereLike('name', "%{$this->search}%")->orWhereLike('phone', "%{$this->search}%"))))
                ->latest('period')->latest('id')
                ->paginate(20),
        ]);
    }
}
