<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\BankTransaction;
use Illuminate\Database\Eloquent\Builder;

/** Filters of the bank-transaction journal (spec §8.4 date, type; plus account), shared by the page and its export. */
class TransactionFilters
{
    /** @param  array<string, mixed>  $f  from, to (Y-m-d), type, account */
    public static function apply(array $f): Builder
    {
        $date = fn (string $key) => is_string($f[$key] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$key]) ? $f[$key] : null;

        return BankTransaction::query()
            ->when($date('from'), fn ($q, $from) => $q->where('date', '>=', $from))
            ->when($date('to'), fn ($q, $to) => $q->where('date', '<=', $to))
            ->when(TransactionType::tryFrom((string) ($f['type'] ?? '')), fn ($q, $type) => $q->where('type', $type))
            ->when(ctype_digit((string) ($f['account'] ?? '')), fn ($q) => $q->where('account_id', (int) $f['account']));
    }
}
