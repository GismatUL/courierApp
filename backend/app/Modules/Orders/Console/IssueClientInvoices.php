<?php

namespace App\Modules\Orders\Console;

use App\Modules\Orders\Services\ClientInvoices;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** Monthly statements of business accounts; scheduled on the 1st for the previous month. */
class IssueClientInvoices extends Command
{
    protected $signature = 'orders:issue-invoices {--month= : YYYY-MM (default: last month, Baku time)}';

    protected $description = 'Issue monthly statements of delivered website orders for business accounts';

    public function handle(ClientInvoices $invoices): int
    {
        $month = $this->option('month')
            ? CarbonImmutable::createFromFormat('!Y-m', $this->option('month'), 'Asia/Baku')
            : CarbonImmutable::now('Asia/Baku')->subMonthNoOverflow();

        if (! $month) {
            $this->error('--month must look like 2026-11.');

            return self::INVALID;
        }

        $issued = $invoices->issueForMonth($month);
        $this->info("{$issued->count()} statement(s) issued for {$month->format('Y-m')}.");

        return self::SUCCESS;
    }
}
