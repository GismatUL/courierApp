<?php

namespace App\Modules\Clients\Services;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place an account's balance changes: row lock on the account, never below zero, one journal row per
 * movement, at most one movement of a type per source (a repeated call returns the first one).
 */
class Wallet
{
    public function credit(ClientAccount $account, string $amount, string $type, ?Model $source = null, ?string $note = null, ?int $staffId = null): WalletTransaction
    {
        return $this->move($account, $amount, $type, $source, $note, $staffId);
    }

    /** @throws ValidationException when the balance is too low (field "payment_method") */
    public function debit(ClientAccount $account, string $amount, string $type, ?Model $source = null, ?string $note = null, ?int $staffId = null): WalletTransaction
    {
        return $this->move($account, bcmul($amount, '-1', 2), $type, $source, $note, $staffId);
    }

    private function move(ClientAccount $account, string $amount, string $type, ?Model $source, ?string $note, ?int $staffId): WalletTransaction
    {
        abort_unless(array_key_exists($type, WalletTransaction::TYPES), 500, 'Unknown wallet movement.');

        return DB::transaction(function () use ($account, $amount, $type, $source, $note, $staffId) {
            $locked = ClientAccount::query()->lockForUpdate()->findOrFail($account->account()->id);

            if ($source && ($done = WalletTransaction::query()->where('type', $type)->whereMorphedTo('source', $source)->first())) {
                return $done;
            }

            $after = bcadd((string) $locked->balance, $amount, 2);

            if (bccomp($after, '0', 2) < 0) {
                throw ValidationException::withMessages(['payment_method' => __('Balansda kifayət qədər vəsait yoxdur (balans: :balance ₼).', [
                    'balance' => number_format((float) $locked->balance, 2, ',', ' '),
                ])]);
            }

            $locked->forceFill(['balance' => $after])->save();
            $account->setAttribute('balance', $after);

            return WalletTransaction::create([
                'client_account_id' => $locked->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $after,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'note' => $note,
                'created_by' => $staffId,
            ]);
        });
    }
}
