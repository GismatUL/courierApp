<?php

namespace App\Modules\Parcels\Http;

use App\Modules\Parcels\Enums\ParcelStatus;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Models\ParcelEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * "Change Location" (old system: /v/{code}): a public, signed page where the recipient marks the exact address on
 * the map and leaves a note for the courier. Saving sets map_status = 1 and logs an "address_confirmed" event whose
 * "before" values let staff undo it from the parcel list.
 */
class ParcelLocationController
{
    /** Once the parcel has reached the recipient or gone back, the address can no longer change. */
    private const CLOSED = [
        ParcelStatus::Delivered, ParcelStatus::PartialDelivered, ParcelStatus::ReturnReceivedByMerchant,
        ParcelStatus::ReturnedToMerchant, ParcelStatus::Lost,
    ];

    public function show(Parcel $parcel): View
    {
        return view('parcels::public-location', [
            'parcel' => $parcel->load('merchant:id,business_name'),
            'closed' => in_array($parcel->status, self::CLOSED, true),
            'saved' => session('location-saved', false),
        ]);
    }

    public function update(Request $request, Parcel $parcel): RedirectResponse
    {
        abort_if(in_array($parcel->status, self::CLOSED, true), 403, 'Bu sifariş üçün ünvan artıq dəyişdirilə bilməz.');

        $data = $request->validate([
            'address' => ['required', 'string', 'max:500'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            // Azerbaijan, with a margin
            'lat' => ['required', 'numeric', 'between:38,42.5'],
            'long' => ['required', 'numeric', 'between:44.5,51'],
        ], attributes: ['address' => 'Ünvan', 'customer_note' => 'Qeyd', 'lat' => 'Xəritədə nöqtə', 'long' => 'Xəritədə nöqtə']);

        DB::transaction(function () use ($parcel, $data) {
            $parcel = Parcel::query()->lockForUpdate()->findOrFail($parcel->id);
            $before = [
                'customer_address' => $parcel->customer_address, 'latitude' => $parcel->latitude, 'longitude' => $parcel->longitude,
                'map_status' => $parcel->map_status, 'customer_note' => $parcel->customer_note,
            ];

            $parcel->forceFill([
                'customer_address' => trim($data['address']),
                'latitude' => round((float) $data['lat'], 7),
                'longitude' => round((float) $data['long'], 7),
                'map_status' => 1,
                'customer_note' => filled($data['customer_note'] ?? null) ? trim($data['customer_note']) : null,
            ])->save();

            ParcelEvent::create([
                'parcel_id' => $parcel->id, 'action' => 'address_confirmed', 'from_status' => $parcel->status, 'status' => $parcel->status,
                'note' => $parcel->customer_note, 'latitude' => $parcel->latitude, 'longitude' => $parcel->longitude,
                'before' => $before, 'meta' => ['address' => $parcel->customer_address],
            ]);
        });

        return redirect()->to($request->fullUrl())->with('location-saved', true);
    }
}
