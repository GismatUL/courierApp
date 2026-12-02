<?php

namespace App\Modules\Finance\Http;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\BankTransaction;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Income;
use App\Modules\Finance\Models\MerchantInvoice;
use App\Modules\Finance\Services\FinanceEntries;
use App\Modules\Finance\Services\TransactionFilters;
use App\Shared\Http\PrivateFile;
use App\Shared\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Receipts (private files), the journal's Excel export and the printable invoice; permissions are checked by the routes. */
class FinanceFileController extends Controller
{
    public function incomeReceipt(Income $income): StreamedResponse
    {
        return PrivateFile::response(FinanceEntries::DISK, $income->receipt, "gelir-{$income->id}-qaime");
    }

    public function expenseReceipt(Expense $expense): StreamedResponse
    {
        return PrivateFile::response(FinanceEntries::DISK, $expense->receipt, "xerc-{$expense->id}-qaime");
    }

    public function transactions(Request $request): StreamedResponse
    {
        $rows = TransactionFilters::apply($request->query())
            ->with(['account', 'hub:id,name', 'courier.user:id,name', 'merchant:id,business_name'])
            ->orderByDesc('id')
            ->lazy(500)
            ->map(fn (BankTransaction $t) => [
                $t->id, $t->account?->account_no, $t->account?->holder_name, $t->type->label(), $t->hub?->name, $t->courier?->user->name,
                $t->merchant?->business_name, (float) $t->amount, $t->date->format('Y-m-d'), $t->note,
            ]);

        return Spreadsheet::download('bank-emeliyyatlari-'.now('Asia/Baku')->format('Y-m-d-His').'.xlsx', [
            '#', 'Hesab nömrəsi', 'Ad', 'Növ', 'Mərkəz', 'Kuryer', 'Partnyor', 'Məbləğ', 'Tarix', 'Qeyd',
        ], $rows);
    }

    public function invoice(MerchantInvoice $invoice): View
    {
        abort_if($invoice->status === InvoiceStatus::Paid && Gate::denies('paid_invoice_read'), 403);

        return view('finance::invoice', [
            'invoice' => $invoice->load(['merchant', 'parcels' => fn ($q) => $q->orderBy('parcels.id')]),
        ]);
    }
}
