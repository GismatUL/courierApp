<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Parcels\Events\ParcelStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Listener: a delivery journals its delivery fee as income (spec §8.4 sample "Gəlir · Kuryer Nazim · AZERCELL ·
 * 2.00 · Çatdırılma haqqı"). No account is touched: the money is still with the courier until "Kuryerdən alındı".
 * Undoing the delivery removes the row; nothing on a parcel that is on a merchant invoice can be undone.
 * Runs inside the workflow's transaction, so a refusal rolls the whole undo back.
 */
class RecordDeliveryFee
{
    private const DELIVERY_ACTIONS = ['delivered', 'partial_delivered'];

    public function __construct(private readonly AccountLedger $ledger) {}

    public function handle(ParcelStatusChanged $changed): void
    {
        $parcel = $changed->parcel;

        if (in_array($changed->event->action, self::DELIVERY_ACTIONS, true)) {
            $fee = round((float) $parcel->total - (float) $parcel->cash_collection, 2);

            if ($fee > 0) {
                $this->ledger->post(TransactionType::Income, null, $fee, $changed->event, [
                    'note' => "Çatdırılma haqqı · {$parcel->tracking_id}",
                    'hub_id' => $parcel->hub_id, 'delivery_man_id' => $parcel->delivery_man_id, 'merchant_id' => $parcel->merchant_id,
                ]);
            }

            return;
        }

        if ($changed->event->action !== 'undo' || ! $changed->revertedEvent) {
            return;
        }

        // Invoiced parcels are final (delivered or returned): the invoice totals depend on them.
        if (DB::table('merchant_invoice_parcel')->where('parcel_id', $parcel->id)->exists()) {
            throw ValidationException::withMessages(['action' => 'Paket partnyor fakturasına daxildir; əvvəlcə fakturanı silin.']);
        }

        if (in_array($changed->revertedEvent->action, self::DELIVERY_ACTIONS, true)) {
            $this->ledger->reverse($changed->revertedEvent);
        }
    }
}
