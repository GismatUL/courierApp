<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\BankTransaction;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The only way to change an account balance and to write the bank-transaction journal (spec §8.4).
 * post() moves money in or out of an account (or, with no account, only journals it) and remembers the
 * source; reverse() undoes everything a source posted. Account rows are locked, a balance never goes below zero.
 * Other modules (Payroll) call this service, never the tables.
 */
class AccountLedger
{
    /** @param  array{date?: mixed, note?: ?string, hub_id?: ?int, delivery_man_id?: ?int, merchant_id?: ?int}  $details */
    public function post(TransactionType $type, ?Account $account, string|float $amount, Model $source, array $details = []): BankTransaction
    {
        $amount = round((float) $amount, 2);

        if ($amount <= 0) {
            throw new DomainException('Məbləğ müsbət olmalıdır.');
        }

        return DB::transaction(function () use ($type, $account, $amount, $source, $details) {
            if ($account) {
                $this->move($account->id, $type === TransactionType::Income ? $amount : -$amount);
            }

            return BankTransaction::create([
                'account_id' => $account?->id,
                'type' => $type,
                'amount' => $amount,
                'date' => $details['date'] ?? now('Asia/Baku')->toDateString(),
                'note' => $details['note'] ?? null,
                'hub_id' => $details['hub_id'] ?? null,
                'delivery_man_id' => $details['delivery_man_id'] ?? null,
                'merchant_id' => $details['merchant_id'] ?? null,
                'source_type' => $source->getMorphClass(),
                'source_id' => $source->getKey(),
            ]);
        });
    }

    /** Undoes every journal row of the source and its effect on the account balances. */
    public function reverse(Model $source): void
    {
        DB::transaction(function () use ($source) {
            $rows = BankTransaction::query()
                ->where('source_type', $source->getMorphClass())->where('source_id', $source->getKey())
                ->lockForUpdate()->get();

            foreach ($rows as $row) {
                if ($row->account_id) {
                    $this->move($row->account_id, $row->type === TransactionType::Income ? -(float) $row->amount : (float) $row->amount);
                }
                $row->delete();
            }
        });
    }

    /** Sets the opening balance of a new account (spec §8.1 opening_balance). */
    public function open(Account $account, string|float $openingBalance): void
    {
        $account->forceFill(['opening_balance' => round((float) $openingBalance, 2), 'balance' => round((float) $openingBalance, 2)])->save();
    }

    private function move(int $accountId, float $delta): void
    {
        $account = Account::query()->lockForUpdate()->findOrFail($accountId);
        $next = round((float) $account->balance + $delta, 2);

        if ($next < 0) {
            throw new DomainException("Hesabda kifayət qədər vəsait yoxdur ({$account->holder_name}: ".number_format((float) $account->balance, 2).' ₼).');
        }

        $account->forceFill(['balance' => $next])->save();
    }
}
