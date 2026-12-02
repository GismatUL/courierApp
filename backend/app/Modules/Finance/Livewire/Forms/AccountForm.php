<?php

namespace App\Modules\Finance\Livewire\Forms;

use App\Modules\Finance\Enums\Gateway;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Services\AccountLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Spec §8.1 form. The opening balance is set once, on create; afterwards the balance moves only through the ledger. */
class AccountForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $type = 'admin';

    public string $user_id = '';

    public string $gateway = 'cash';

    public string $holder_name = '';

    public string $account_no = '';

    public string $bank = '';

    public string $branch_name = '';

    public string $mobile = '';

    public string $account_type = '';

    public string $opening_balance = '0';

    public bool $status = true;

    public function setRecord(?int $id): void
    {
        $this->reset();

        if ($id === null) {
            return;
        }

        $account = Account::findOrFail($id);
        $this->id = $account->id;
        $this->fill([
            'type' => $account->type, 'user_id' => (string) $account->user_id, 'gateway' => $account->gateway->value,
            'holder_name' => $account->holder_name, 'account_no' => (string) $account->account_no, 'bank' => (string) $account->bank,
            'branch_name' => (string) $account->branch_name, 'mobile' => (string) $account->mobile,
            'account_type' => (string) $account->account_type, 'opening_balance' => (string) $account->opening_balance, 'status' => $account->status,
        ]);
    }

    protected function rules(): array
    {
        $bankLike = in_array($this->gateway, ['bank', 'pos', 'card'], true);

        return [
            'type' => ['required', Rule::in(array_keys(Account::TYPES))],
            'user_id' => [Rule::requiredIf($this->type === 'user'), 'nullable', 'integer', Rule::exists('users', 'id')->where('panel_access', true)],
            'gateway' => ['required', Rule::enum(Gateway::class)],
            'holder_name' => ['required', 'string', 'max:255'],
            'account_no' => [Rule::requiredIf($bankLike), 'nullable', 'string', 'max:50'],
            'bank' => [Rule::requiredIf($this->gateway === 'bank'), 'nullable', Rule::in(Gateway::BANKS)],
            'branch_name' => ['nullable', 'string', 'max:100'],
            'mobile' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'account_type' => ['nullable', Rule::in(array_keys(Account::ACCOUNT_TYPES))],
            'opening_balance' => [$this->id ? 'nullable' : 'required', 'numeric', 'min:0', 'max:999999999'],
            'status' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'type' => 'Növ', 'user_id' => 'İstifadəçi', 'gateway' => 'Ödəniş üsulu', 'holder_name' => 'Hesab sahibi',
            'account_no' => 'Hesab nömrəsi', 'bank' => 'Bank', 'branch_name' => 'Filial', 'mobile' => 'Mobil',
            'account_type' => 'Hesab növü', 'opening_balance' => 'Açılış balansı',
        ];
    }

    public function save(): string
    {
        $data = $this->validate();
        $opening = $data['opening_balance'];
        unset($data['opening_balance']);
        $data['user_id'] = $data['type'] === 'user' ? (int) $data['user_id'] : null;

        foreach (['account_no', 'bank', 'branch_name', 'mobile', 'account_type'] as $field) {
            $data[$field] = $data[$field] ?: null;
        }

        if ($this->id) {
            Account::findOrFail($this->id)->update($data);

            return 'Hesab yeniləndi.';
        }

        DB::transaction(fn () => app(AccountLedger::class)->open(Account::create($data), $opening));

        return 'Hesab əlavə edildi.';
    }
}
