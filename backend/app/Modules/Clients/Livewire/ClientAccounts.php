<?php

namespace App\Modules\Clients\Livewire;

use App\Modules\Clients\Enums\AccountType;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Services\Wallet;
use App\Modules\Merchants\Models\Merchant;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Website accounts. Staff can only look them up and (de)activate them; the account holder edits the rest. */
#[Title('Müştəri hesabları')]
class ClientAccounts extends Component
{
    use HasAbilities, Toasts, WithPagination;

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $search = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['type', 'status', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('type', 'status', 'search');
        $this->resetPage();
    }

    protected function abilities(): array
    {
        return ['update' => 'client_account_update', 'wallet' => 'client_wallet_update'];
    }

    /** A deactivated account is signed out on its next request (ValidateClientSession). */
    public function toggleStatus(int $id): void
    {
        $this->authorizeAction('update');
        $account = ClientAccount::findOrFail($id);
        $account->update(['status' => ! $account->status]);
        $this->toast($account->status ? 'Hesab aktiv edildi.' : 'Hesab deaktiv edildi.');
    }

    #[Locked]
    public ?int $walletId = null;

    public string $walletAmount = '';

    public string $walletNote = '';

    public bool $showWallet = false;

    public function openWallet(int $id): void
    {
        $this->authorizeAction('wallet');
        $this->walletId = ClientAccount::query()->whereNull('business_id')->findOrFail($id)->id;
        $this->reset('walletAmount', 'walletNote');
        $this->resetValidation();
        $this->showWallet = true;
    }

    /** Staff correction or a bank-transfer top-up: + credits, − debits (never below zero), always with a reason. */
    public function adjustBalance(Wallet $wallet): void
    {
        $this->authorizeAction('wallet');
        $this->validate([
            'walletAmount' => ['required', 'numeric', 'decimal:0,2', 'between:-100000,100000', 'not_in:0'],
            'walletNote' => ['required', 'string', 'max:255'],
        ], attributes: ['walletAmount' => 'Məbləğ', 'walletNote' => 'Səbəb']);

        $account = ClientAccount::query()->whereNull('business_id')->findOrFail($this->walletId);
        $amount = number_format(abs((float) $this->walletAmount), 2, '.', '');
        $staff = auth()->id();

        try {
            (float) $this->walletAmount > 0
                ? $wallet->credit($account, $amount, 'adjustment', note: $this->walletNote, staffId: $staff)
                : $wallet->debit($account, $amount, 'adjustment', note: $this->walletNote, staffId: $staff);
        } catch (ValidationException $e) {
            $this->addError('walletAmount', $e->validator->errors()->first());

            return;
        }

        $this->showWallet = false;
        $this->toast('Balans yeniləndi.');
    }

    /** Links a business account to the merchant it is billed under (or unlinks it with an empty value). */
    public function linkMerchant(int $id, string $merchantId): void
    {
        $this->authorizeAction('update');
        $account = ClientAccount::query()->whereNull('business_id')->where('type', AccountType::Business)->findOrFail($id);
        $merchant = $merchantId === '' ? null : Merchant::query()->findOrFail((int) $merchantId);
        $account->forceFill(['merchant_id' => $merchant?->id])->save();
        $this->toast($merchant ? "Merçanta bağlandı: {$merchant->business_name}." : 'Merçant əlaqəsi silindi.');
    }

    public function render()
    {
        return view('clients::client-accounts', [
            'accounts' => ClientAccount::query()
                ->with(['business:id,name', 'merchant:id,business_name'])
                ->withCount(['addresses', 'members'])
                ->when(AccountType::tryFrom($this->type), fn ($q, $type) => $q->where('type', $type))
                ->when(in_array($this->status, ['1', '0'], true), fn ($q) => $q->where('status', $this->status === '1'))
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->whereLike('name', "%{$this->search}%")
                    ->orWhereLike('phone', "%{$this->search}%")
                    ->orWhereLike('email', "%{$this->search}%")))
                ->latest('id')
                ->paginate(20),
            'types' => AccountType::cases(),
            'merchants' => Merchant::query()->where('status', true)->orderBy('business_name')->pluck('business_name', 'id'),
        ]);
    }
}
