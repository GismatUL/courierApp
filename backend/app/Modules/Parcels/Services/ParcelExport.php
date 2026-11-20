<?php

namespace App\Modules\Parcels\Services;

use App\Modules\Parcels\Models\Parcel;
use App\Shared\Support\Spreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Excel export of a parcel query (spec §4.8), shared by the parcel list and the courier panel tabs. */
class ParcelExport
{
    public static function download(Builder $query, string $name = 'paketler'): StreamedResponse
    {
        $rows = $query
            ->with(['merchant:id,business_name', 'zone:id,name', 'deliveryMan.user:id,name', 'shelf:id,name'])
            ->orderByDesc('id')
            ->lazy(500)
            ->map(fn (Parcel $p) => [
                $p->tracking_id, $p->invoice_no, $p->merchant_invoice_no, $p->merchant->business_name, $p->customer_name,
                $p->customer_phone, $p->customer_address, $p->zone->name, $p->shelf?->name, $p->status->label(), $p->deliveryMan?->user->name,
                (float) $p->delivery_charge, $p->parcel_count, (float) $p->cash_collection, (float) $p->total,
                $p->created_date?->timezone('Asia/Baku')->format('Y-m-d H:i'),
            ]);

        return Spreadsheet::download($name.'-'.now('Asia/Baku')->format('Y-m-d-His').'.xlsx', [
            'İzləmə kodu', 'Qaimə №', 'Partnyor qaiməsi', 'Partnyor', 'Müştəri', 'Telefon', 'Ünvan', 'Zona', 'Qutu', 'Status', 'Kuryer',
            'Çatdırılma qiyməti', 'Say', 'Nağd toplama', 'Ümumi', 'Tarix',
        ], $rows);
    }
}
