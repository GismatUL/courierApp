<?php

namespace App\Modules\Finance\Livewire;

use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\MerchantInvoice;
use App\Modules\Finance\Services\MerchantInvoices;
use App\Modules\Merchants\Models\Merchant;
use App\Shared\Livewire\Concerns\Toasts;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * "Faktura" tab of the merchant card (spec §6.5): # · Faktura ID · Tarix · Ümumi Qiymət · Nağd Toplama · Ödəniləcək ·
 * Status · Vəziyyət Yeniləmə. The merchant id is locked and every lookup is scoped to it (IDOR).
 * Paid invoices are listed only with paid_invoice_read.
 */
class MerchantInvoiceTab extends Component
{
    use Toasts, WithPagination;

    #[Locked]
    public int $merchantId;

    public bool $generating = false;

    public string $until = '';

    public string $note = '';

    /** Not locked (the modal closes it), but pay() looks it up through the merchant-scoped query. */
    public ?int $payingId = null;

    public string $accountId = '';

    public string $paidDate = '';

    public ?int $deletingId = null;

    public function mount(int $merchantId): void
    {
        Gate::authorize('invoice_read');
        $this->merchantId = $merchantId;
    }

    private function invoices(): Builder
    {
        return MerchantInvoice::query()->where('merchant_id', $this->merchantId)
            ->when(Gate::denies('paid_invoice_read'), fn ($q) => $q->where('status', InvoiceStatus::Unpaid));
    }

    public function openGenerate(): void
    {
        Gate::authorize('invoice_generate_menually');
        $this->resetValidation();
        $this->until = now('Asia/Baku')->toDateString();
        $this->note = '';
        $this->generating = true;
    }

    public function generate(MerchantInvoices $invoices): void
    {
        Gate::authorize('invoice_generate_menually');
        $this->validate(['until' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Baku')->toDateString()], 'note' => ['nullable', 'string', 'max:500']], [], ['until' => 'Tarixədək']);

        $invoice = $invoices->generate(Merchant::findOrFail($this->merchantId), $this->until, $this->note, Auth::id());
        $this->generating = false;
        $this->toast("Faktura {$invoice->invoice_no} yaradıldı: {$invoice->parcels()->count()} paket.");
    }

    public function openPay(int $id): void
    {
        Gate::authorize('invoice_status_update');
        $invoice = $this->invoices()->findOrFail($id);
        $this->resetValidation();
        $this->payingId = $invoice->id;
        $this->accountId = '';
        $this->paidDate = now('Asia/Baku')->toDateString();
    }

    public function pay(MerchantInvoices $invoices): void
    {
        Gate::authorize('invoice_status_update');
        $invoice = $this->invoices()->findOrFail($this->payingId);
        $this->validate(['paidDate' => ['required', 'date_format:Y-m-d'], 'accountId' => ['nullable', 'integer']], [], ['paidDate' => 'Tarix', 'accountId' => 'Hesab']);

        try {
            $invoices->markPaid($invoice, ctype_digit($this->accountId) ? Account::find((int) $this->accountId) : null, $this->paidDate);
        } catch (DomainException $e) {
            $this->addError('accountId', $e->getMessage());

            return;
        }

        $this->payingId = null;
        $this->toast('Faktura ödənilmiş kimi qeyd edildi.');
    }

    public function reopen(int $id, MerchantInvoices $invoices): void
    {
        Gate::authorize('invoice_status_update');

        try {
            $invoices->markUnpaid($this->invoices()->findOrFail($id));
        } catch (DomainException $e) {
            $this->toast($e->getMessage(), 'error');

            return;
        }

        $this->toast('Faktura yenidən ödənilməmiş oldu; ödəniş hesabdan geri alındı.');
    }

    public function confirmDelete(int $id): void
    {
        Gate::authorize('invoice_generate_menually');
        $this->deletingId = $this->invoices()->findOrFail($id)->id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(MerchantInvoices $invoices): void
    {
        Gate::authorize('invoice_generate_menually');
        $invoice = $this->invoices()->findOrFail($this->deletingId);
        $this->deletingId = null;
        $invoices->delete($invoice);
        $this->toast('Faktura silindi; paketlər yenidən fakturalana bilər.');
    }

    public function render()
    {
        $preview = $this->generating && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->until)
            ? app(MerchantInvoices::class)->pending(Merchant::findOrFail($this->merchantId), $this->until)
            : null;
        $paying = $this->payingId ? $this->invoices()->find($this->payingId) : null;

        return view('finance::merchant-invoices', [
            'invoices' => $this->invoices()->withCount('parcels')->orderByDesc('id')->paginate(20),
            'preview' => $preview ? ['count' => $preview->count(), 'charge' => $preview->sum('charge'), 'collected' => $preview->sum('collected')] : null,
            'paying' => $paying,
            'accounts' => $paying ? Account::query()->where('status', true)->orderBy('holder_name')->get() : collect(),
        ]);
    }
}
