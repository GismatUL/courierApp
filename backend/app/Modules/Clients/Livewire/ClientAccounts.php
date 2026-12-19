<?php

namespace App\Modules\Clients\Livewire;

use App\Modules\Clients\Enums\AccountType;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Services\Wallet;
use App\Modules\Merchants\Models\Merchant;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use App\Shared\Support\Phone;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Website accounts. Staff look them up, (de)activate them and can register one for a client who orders by
 * phone; the account holder edits the rest.
 */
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
        return ['create' => 'client_account_create', 'update' => 'client_account_update', 'wallet' => 'client_wallet_update'];
    }

    public bool $showCreate = false;

    public string $newType = 'individual';

    public string $newName = '';

    public string $newPhone = '';

    public string $newEmail = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public bool $newStatus = true;

    public function openCreate(): void
    {
        $this->authorizeAction('create');
        $this->resetCreateForm();
        $this->showCreate = true;
    }

    /**
     * Registers an account for a client (e.g. one who orders by phone). Without a password the client
     * signs in with an SMS code, exactly like an account created by SMS sign-in on the website.
     */
    public function createAccount(): void
    {
        $this->authorizeAction('create');
        $this->newPhone = Phone::normalize($this->newPhone);
        $this->newEmail = trim($this->newEmail);

        $data = $this->validate([
            'newType' => ['required', Rule::enum(AccountType::class)],
            'newName' => ['required', 'string', 'max:100'],
            'newPhone' => ['required', 'string', 'regex:'.Phone::PATTERN, Rule::unique('client_accounts', 'phone')],
            'newEmail' => ['nullable', 'email', 'max:255', Rule::unique('client_accounts', 'email')],
            'newPassword' => [
                'nullable', 'string', 'confirmed', Password::min(8)->letters()->numbers(),
                // bcrypt ignores everything after 72 bytes
                fn (string $attribute, mixed $value, Closure $fail) => strlen((string) $value) > 72 ? $fail(__('Şifrə ən çox 72 bayt ola bilər.')) : null,
            ],
            'newStatus' => ['boolean'],
        ], [
            'newPhone.regex' => __('Telefon +994XXXXXXXXX formatında olmalıdır.'),
            'newPhone.unique' => __('Bu nömrə ilə hesab artıq var.'),
            'newEmail.unique' => __('Bu email ilə hesab artıq var.'),
        ], [
            'newType' => 'Növ', 'newName' => 'Ad', 'newPhone' => 'Telefon', 'newEmail' => 'Email', 'newPassword' => 'Şifrə',
        ]);

        $account = ClientAccount::create([
            'type' => $data['newType'],
            'name' => $data['newName'],
            'phone' => $data['newPhone'],
            'email' => $data['newEmail'] ?: null,
            'password' => $data['newPassword'] ?: null,
            'status' => $data['newStatus'],
        ]);

        $this->showCreate = false;
        $this->resetCreateForm();
        $this->resetPage();
        $this->toast("Hesab yaradıldı: {$account->phone}.");
    }

    private function resetCreateForm(): void
    {
        $this->reset('newType', 'newName', 'newPhone', 'newEmail', 'newPassword', 'newPassword_confirmation', 'newStatus');
        $this->resetValidation();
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
