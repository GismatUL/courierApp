<?php

namespace App\Modules\Finance\Livewire\Forms;

use App\Modules\Couriers\Enums\BalanceChannel;
use App\Modules\Finance\Models\AccountHead;
use App\Modules\Finance\Models\Entry;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Income;
use App\Modules\Parcels\Models\Parcel;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * Spec §8.2 / §8.3 form for an income or an expense. The head decides which party is required:
 * "Kuryerdən alındı" needs the courier and the balance channel, "Partnyordan alındı" / "Partnyora ödəniş" the merchant.
 * When editing, only title, date, note and receipt can change (the service keeps the money as posted).
 */
class EntryForm extends Form
{
    #[Locked]
    public string $kind = 'income';

    #[Locked]
    public ?int $id = null;

    public string $account_head_id = '';

    public string $title = '';

    public string $tracking_id = '';

    public string $date = '';

    public string $delivery_man_id = '';

    public string $merchant_id = '';

    public string $hub_id = '';

    public string $user_id = '';

    public string $pay_type = '';

    public string $account_id = '';

    public string $amount = '';

    public string $note = '';

    /** @return class-string<Entry> */
    public function model(): string
    {
        return $this->kind === 'income' ? Income::class : Expense::class;
    }

    public function setRecord(?int $id): void
    {
        $this->reset(array_diff(array_keys($this->all()), ['kind']));
        $this->date = now('Asia/Baku')->toDateString();

        if ($id === null) {
            return;
        }

        $entry = $this->model()::with('parcel:id,tracking_id')->findOrFail($id);
        $this->id = $entry->id;
        $this->fill([
            'account_head_id' => (string) $entry->account_head_id, 'title' => (string) $entry->title,
            'tracking_id' => (string) $entry->parcel?->tracking_id, 'date' => $entry->date->toDateString(),
            'delivery_man_id' => (string) $entry->delivery_man_id, 'merchant_id' => (string) $entry->merchant_id,
            'hub_id' => (string) $entry->hub_id, 'user_id' => (string) $entry->user_id, 'pay_type' => (string) $entry->pay_type?->value,
            'account_id' => (string) $entry->account_id, 'amount' => (string) $entry->amount, 'note' => (string) $entry->note,
        ]);
    }

    public function head(): ?AccountHead
    {
        return ctype_digit($this->account_head_id) ? AccountHead::where('type', $this->kind)->find((int) $this->account_head_id) : null;
    }

    protected function rules(): array
    {
        $details = [
            'title' => ['nullable', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->id) {
            return $details;
        }

        $source = $this->head()?->source;

        return $details + [
            'account_head_id' => ['required', 'integer', Rule::exists('account_heads', 'id')->where('type', $this->kind)],
            'tracking_id' => ['nullable', 'string', 'max:30', Rule::exists('parcels', 'tracking_id')],
            'delivery_man_id' => [Rule::requiredIf($source === 'courier'), 'nullable', 'integer', 'exists:delivery_men,id'],
            'pay_type' => [Rule::requiredIf($source === 'courier'), 'nullable', Rule::enum(BalanceChannel::class)],
            'merchant_id' => [Rule::requiredIf($source === 'merchant'), 'nullable', 'integer', 'exists:merchants,id'],
            'hub_id' => ['nullable', 'integer', 'exists:hubs,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('status', true)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
        ];
    }

    protected function messages(): array
    {
        return ['tracking_id.exists' => 'Bu izləmə kodu ilə paket tapılmadı.', 'account_id.exists' => 'Aktiv hesab seçin.'];
    }

    protected function validationAttributes(): array
    {
        return [
            'account_head_id' => 'Hesab başlığı', 'title' => 'Başlıq', 'tracking_id' => 'İzləmə kodu', 'date' => 'Tarix',
            'delivery_man_id' => 'Kuryer', 'pay_type' => 'Hansı balansdan', 'merchant_id' => 'Partnyor', 'hub_id' => 'Mərkəz',
            'user_id' => 'İstifadəçi', 'account_id' => $this->kind === 'income' ? 'Hesaba' : 'Hesabdan', 'amount' => 'Məbləğ', 'note' => 'Qeyd',
        ];
    }

    /** @return array<string, mixed> validated data, with the tracking code resolved to parcel_id */
    public function data(): array
    {
        $data = $this->validate();

        if (! $this->id) {
            $source = $this->head()?->source;
            $data['parcel_id'] = $data['tracking_id'] ? Parcel::where('tracking_id', $data['tracking_id'])->value('id') : null;

            // Only the party the head asks for is kept, so a stale hidden field can't move someone else's balance.
            if ($source !== 'courier') {
                $data['delivery_man_id'] = $this->kind === 'expense' ? $data['delivery_man_id'] : null;
                $data['pay_type'] = null;
            }
        }

        return $data;
    }
}
