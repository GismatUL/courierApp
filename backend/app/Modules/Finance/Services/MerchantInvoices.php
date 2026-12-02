<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\MerchantInvoice;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Parcels\Enums\ParcelStatus;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Models\ParcelProof;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Partnyor fakturası (spec §6.5). The old system had no invoices to observe (§13.4), so the rule is the
 * spec's notional model: for the merchant's parcels finished up to a date and not yet invoiced,
 *   collected = what the courier took (cash + POS + card of the proof of delivery),
 *   charge    = our fee: the delivery price (total − COD) for a delivery, return_charge_pct % of it for a return,
 *   payable   = collected − charge (negative: the merchant owes us).
 * Paying posts the payable through the ledger (expense to the merchant, or income when negative).
 */
class MerchantInvoices
{
    public const DELIVERED = [ParcelStatus::Delivered, ParcelStatus::PartialDelivered];

    public const RETURNED = [ParcelStatus::ReturnedToMerchant, ParcelStatus::ReturnReceivedByMerchant];

    public function __construct(private readonly AccountLedger $ledger) {}

    /** @return Collection<int, array{parcel: Parcel, charge: float, collected: float}> */
    public function pending(Merchant $merchant, string $until): Collection
    {
        $end = Carbon::parse($until, 'Asia/Baku')->endOfDay()->utc();

        $parcels = Parcel::query()
            ->where('merchant_id', $merchant->id)
            ->whereIn('status', [...self::DELIVERED, ...self::RETURNED])
            ->where(fn ($q) => $q->where('delivered_at', '<=', $end)->orWhere(fn ($q) => $q->whereNull('delivered_at')->where('status_updated_at', '<=', $end)))
            ->whereNotIn('id', DB::table('merchant_invoice_parcel')->select('parcel_id'))
            ->orderBy('id')
            ->get();

        $collected = ParcelProof::query()->whereIn('parcel_id', $parcels->pluck('id'))
            ->selectRaw('parcel_id, sum(cash_pay + pos_pay + card_pay) as amount')->groupBy('parcel_id')->pluck('amount', 'parcel_id');

        return $parcels->map(function (Parcel $parcel) use ($merchant, $collected) {
            $fee = max(0, (float) $parcel->total - (float) $parcel->cash_collection);
            $returned = in_array($parcel->status, self::RETURNED, true);

            return [
                'parcel' => $parcel,
                'charge' => round($returned ? $fee * (float) $merchant->return_charge_pct / 100 : $fee, 2),
                'collected' => $returned ? 0.0 : round((float) ($collected[$parcel->id] ?? 0), 2),
            ];
        });
    }

    public function generate(Merchant $merchant, string $until, ?string $note, ?int $actorId): MerchantInvoice
    {
        return DB::transaction(function () use ($merchant, $until, $note, $actorId) {
            Merchant::query()->lockForUpdate()->findOrFail($merchant->id);
            $lines = $this->pending($merchant, $until);

            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['until' => 'Bu tarixədək fakturaya düşməmiş çatdırılmış və ya qaytarılmış paket yoxdur.']);
            }

            $total = round($lines->sum('charge'), 2);
            $collected = round($lines->sum('collected'), 2);

            $invoice = MerchantInvoice::create([
                'merchant_id' => $merchant->id,
                'invoice_no' => 'FKT-'.now('Asia/Baku')->format('ymdHis').'-'.$merchant->id,
                'date' => now('Asia/Baku')->toDateString(),
                'period_to' => $until,
                'total' => $total,
                'cash_collection' => $collected,
                'payable' => round($collected - $total, 2),
                'note' => $note ?: null,
                'created_by' => $actorId,
            ]);
            $invoice->forceFill(['invoice_no' => sprintf('FKT-%06d', $invoice->id)])->save();
            $invoice->parcels()->attach($lines->mapWithKeys(fn ($line) => [$line['parcel']->id => ['charge' => $line['charge'], 'collected' => $line['collected']]])->all());

            return $invoice;
        });
    }

    /** "Vəziyyət Yeniləmə" to Ödənilmiş; a non-zero payable needs the account it is paid from / into. */
    public function markPaid(MerchantInvoice $invoice, ?Account $account, string $date): void
    {
        DB::transaction(function () use ($invoice, $account, $date) {
            $invoice = MerchantInvoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status === InvoiceStatus::Paid) {
                throw ValidationException::withMessages(['account_id' => 'Faktura artıq ödənilib.']);
            }

            $payable = (float) $invoice->payable;

            if ($payable != 0.0) {
                if (! $account || ! $account->status) {
                    throw ValidationException::withMessages(['account_id' => 'Aktiv hesab seçin.']);
                }

                $this->ledger->post($payable > 0 ? TransactionType::Expense : TransactionType::Income, $account, abs($payable), $invoice, [
                    'date' => $date, 'merchant_id' => $invoice->merchant_id,
                    'note' => ($payable > 0 ? 'Partnyora ödəniş' : 'Partnyordan alındı')." · {$invoice->invoice_no}",
                ]);
            }

            $invoice->forceFill(['status' => InvoiceStatus::Paid, 'account_id' => $payable != 0.0 ? $account->id : null, 'paid_at' => now()])->save();
        });
    }

    /** Back to Ödənilməmiş: the payment is reversed on the account. */
    public function markUnpaid(MerchantInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice = MerchantInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->ledger->reverse($invoice);
            $invoice->forceFill(['status' => InvoiceStatus::Unpaid, 'account_id' => null, 'paid_at' => null])->save();
        });
    }

    /** Only an unpaid invoice can be deleted; its parcels become invoiceable again. */
    public function delete(MerchantInvoice $invoice): void
    {
        if ($invoice->status === InvoiceStatus::Paid) {
            throw ValidationException::withMessages(['invoice' => 'Ödənilmiş faktura silinə bilməz; əvvəlcə statusu dəyişin.']);
        }

        $invoice->delete();
    }
}
