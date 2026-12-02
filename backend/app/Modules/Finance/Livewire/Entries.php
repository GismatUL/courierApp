<?php

namespace App\Modules\Finance\Livewire;

use App\Modules\Access\Models\User;
use App\Modules\Couriers\Enums\BalanceChannel;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Finance\Livewire\Forms\EntryForm;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\AccountHead;
use App\Modules\Finance\Services\FinanceEntries;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Network\Models\Hub;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Gəlir / Xərc list with the add / edit modal (spec §8.2–8.3): # · Hesab başlığı · Təfərrüatlar · Hesab · Tarix ·
 * Qaimə · Məbləğ · Qeyd. "Kuryerdən alındı" also needs cash_received_from_delivery_man_create.
 * Deleting reverses the entry on the account (and on the courier's balance).
 */
abstract class Entries extends Component
{
    use HasAbilities, Toasts, WithFileUploads, WithPagination;

    public EntryForm $form;

    public bool $showForm = false;

    public $receipt = null;

    public ?int $deletingId = null;

    #[Url(as: 'account', except: '')]
    public string $accountId = '';

    #[Url(as: 'courier', except: '')]
    public string $courierId = '';

    #[Url(except: '')]
    public string $dateFrom = '';

    #[Url(except: '')]
    public string $dateTo = '';

    abstract protected function kind(): string;

    public function boot(): void
    {
        $this->form->kind = $this->kind();
    }

    protected function abilities(): array
    {
        $prefix = $this->kind();

        return ['create' => "{$prefix}_create", 'update' => "{$prefix}_update", 'delete' => "{$prefix}_delete"];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['accountId', 'courierId', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('accountId', 'courierId', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorizeAction('create');
        $this->openForm(null);
    }

    public function edit(int $id): void
    {
        $this->authorizeAction('update');
        $this->openForm($id);
    }

    private function openForm(?int $id): void
    {
        $this->form->resetValidation();
        $this->resetValidation('receipt');
        $this->form->setRecord($id);
        $this->receipt = null;
        $this->showForm = true;
    }

    public function save(FinanceEntries $entries): void
    {
        $this->authorizeAction($this->form->id ? 'update' : 'create');
        $this->validate(['receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120']], ['receipt.mimes' => 'Yalnız :values faylı yükləmək olar.'], ['receipt' => 'Qaimə']);
        $data = $this->form->data();

        if ($this->form->id) {
            $entries->updateDetails($this->form->model()::findOrFail($this->form->id), $data, $this->receipt);
            $this->finish('Yeniləndi.');

            return;
        }

        if ($this->form->head()?->source === 'courier') {
            Gate::authorize('cash_received_from_delivery_man_create');
        }

        try {
            $this->kind() === 'income'
                ? $entries->createIncome($data, $this->receipt, Auth::id())
                : $entries->createExpense($data, $this->receipt, Auth::id());
        } catch (DomainException $e) {
            $this->addError('form.amount', $e->getMessage());

            return;
        }

        $this->finish($this->kind() === 'income' ? 'Gəlir əlavə edildi.' : 'Xərc əlavə edildi.');
    }

    private function finish(string $message): void
    {
        $this->showForm = false;
        $this->receipt = null;
        $this->toast($message);
    }

    public function confirmDelete(int $id): void
    {
        $this->authorizeAction('delete');
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(FinanceEntries $entries): void
    {
        $this->authorizeAction('delete');
        $entry = $this->form->model()::findOrFail($this->deletingId);
        $this->deletingId = null;

        if ($entry->delivery_man_id && $entry->pay_type) {
            Gate::authorize('cash_received_from_delivery_man_delete');
        }

        try {
            $entries->delete($entry);
        } catch (DomainException $e) {
            $this->toast($e->getMessage(), 'error');

            return;
        }

        $this->toast('Silindi və hesab balansı geri qaytarıldı.');
    }

    public function render()
    {
        $model = $this->form->model();
        $date = fn (string $value) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
        $head = $this->showForm ? $this->form->head() : null;

        return view('finance::entries', [
            'kind' => $this->kind(),
            'entries' => $model::query()
                ->with(['head:id,name', 'account', 'parcel:id,tracking_id', 'courier.user:id,name', 'merchant:id,business_name', 'hub:id,name', 'user:id,name'])
                ->when(ctype_digit($this->accountId), fn ($q) => $q->where('account_id', (int) $this->accountId))
                ->when(ctype_digit($this->courierId), fn ($q) => $q->where('delivery_man_id', (int) $this->courierId))
                ->when($date($this->dateFrom), fn ($q, $from) => $q->where('date', '>=', $from))
                ->when($date($this->dateTo), fn ($q, $to) => $q->where('date', '<=', $to))
                ->orderByDesc('date')->orderByDesc('id')
                ->paginate(20),
            'accounts' => Account::query()->orderBy('holder_name')->get(),
            'couriers' => Courier::query()->with('user:id,name')->get()->sortBy('user.name'),
            'heads' => AccountHead::query()->where('type', $this->kind())->orderBy('id')->get(),
            'source' => $head?->source,
            'merchants' => $this->showForm ? Merchant::query()->orderBy('business_name')->get(['id', 'business_name']) : collect(),
            'hubs' => $this->showForm ? Hub::query()->orderBy('name')->get(['id', 'name']) : collect(),
            'users' => $this->showForm ? User::query()->where('panel_access', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'channels' => BalanceChannel::cases(),
            'courierBalance' => $head?->source === 'courier' && ctype_digit($this->form->delivery_man_id)
                ? Courier::find((int) $this->form->delivery_man_id) : null,
        ]);
    }
}
