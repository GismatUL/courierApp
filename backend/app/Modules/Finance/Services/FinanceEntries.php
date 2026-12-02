<?php

namespace App\Modules\Finance\Services;

use App\Modules\Couriers\Enums\BalanceChannel;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Services\CourierBalance;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\BankTransaction;
use App\Modules\Finance\Models\Entry;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Income;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Gəlir and Xərc (spec §8.2–8.3). An income adds to the chosen account; "Kuryerdən alındı" also takes the
 * amount off the courier's balance in the chosen channel (never more than the courier holds). An expense
 * takes the amount off the account (never more than its balance). Each posts a journal row.
 * Amount, account and party are fixed once saved: to correct them, delete the entry (which reverses it) and add it again.
 */
class FinanceEntries
{
    public const DISK = 'local';

    public function __construct(private readonly AccountLedger $ledger, private readonly CourierBalance $couriers) {}

    /** @param  array<string, mixed>  $data  validated form data */
    public function createIncome(array $data, ?UploadedFile $receipt, ?int $actorId): Income
    {
        return DB::transaction(function () use ($data, $receipt, $actorId) {
            $income = Income::create($this->attributes($data, $actorId));

            if ($income->delivery_man_id && $income->pay_type) {
                $this->couriers->debit(Courier::findOrFail($income->delivery_man_id), $income->pay_type, $income->amount);
            }

            $this->ledger->post(TransactionType::Income, Account::findOrFail($income->account_id), $income->amount, $income, $this->journal($income));
            $this->storeReceipt($income, $receipt);

            return $income;
        });
    }

    /** @param  array<string, mixed>  $data  validated form data */
    public function createExpense(array $data, ?UploadedFile $receipt, ?int $actorId): Expense
    {
        return DB::transaction(function () use ($data, $receipt, $actorId) {
            $expense = Expense::create($this->attributes($data, $actorId));
            $this->ledger->post(TransactionType::Expense, Account::findOrFail($expense->account_id), $expense->amount, $expense, $this->journal($expense));
            $this->storeReceipt($expense, $receipt);

            return $expense;
        });
    }

    /** Title, date, note and receipt may change; the money stays as posted. */
    public function updateDetails(Entry $entry, array $data, ?UploadedFile $receipt): void
    {
        DB::transaction(function () use ($entry, $data, $receipt) {
            $entry->update(['title' => $data['title'] ?: null, 'date' => $data['date'], 'note' => $data['note'] ?: null]);
            BankTransaction::query()->where('source_type', $entry->getMorphClass())->where('source_id', $entry->id)->update(['date' => $data['date']]);
            $this->storeReceipt($entry, $receipt);
        });
    }

    /** Reverses the entry: the account balance and, for "Kuryerdən alındı", the courier balance go back. */
    public function delete(Entry $entry): void
    {
        DB::transaction(function () use ($entry) {
            $this->ledger->reverse($entry);

            if ($entry instanceof Income && $entry->delivery_man_id && $entry->pay_type) {
                $this->couriers->credit(Courier::findOrFail($entry->delivery_man_id), $entry->pay_type, $entry->amount);
            }

            $entry->delete();
        });

        if ($entry->receipt) {
            Storage::disk(self::DISK)->delete($entry->receipt);
        }
    }

    private function attributes(array $data, ?int $actorId): array
    {
        $channel = isset($data['pay_type']) && $data['pay_type'] !== '' ? BalanceChannel::from($data['pay_type']) : null;

        return [
            'account_head_id' => (int) $data['account_head_id'],
            'account_id' => (int) $data['account_id'],
            'title' => $data['title'] ?: null,
            'parcel_id' => $data['parcel_id'] ?? null,
            'date' => $data['date'],
            'delivery_man_id' => $this->id($data['delivery_man_id'] ?? null),
            'merchant_id' => $this->id($data['merchant_id'] ?? null),
            'hub_id' => $this->id($data['hub_id'] ?? null),
            'user_id' => $this->id($data['user_id'] ?? null),
            'pay_type' => $channel,
            'amount' => round((float) $data['amount'], 2),
            'note' => $data['note'] ?: null,
            'created_by' => $actorId,
        ];
    }

    private function journal(Entry $entry): array
    {
        return [
            'date' => $entry->date, 'note' => $entry->head->name.($entry->title ? ": {$entry->title}" : ''),
            'hub_id' => $entry->hub_id, 'delivery_man_id' => $entry->delivery_man_id, 'merchant_id' => $entry->merchant_id,
        ];
    }

    private function storeReceipt(Entry $entry, ?UploadedFile $file): void
    {
        if (! $file) {
            return;
        }

        $old = $entry->receipt;
        $path = Storage::disk(self::DISK)->putFileAs('finance/receipts', $file, Str::uuid().'.'.$file->extension());
        $entry->forceFill(['receipt' => $path])->save();

        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }
    }

    private function id(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
