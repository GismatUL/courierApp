<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Orders\Models\ClientInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** /api/v1/invoices: the business's monthly statements (admins and finance members; another account's → 404). */
class InvoiceController
{
    public function index(Request $request): JsonResponse
    {
        $invoices = ClientInvoice::query()->where('client_account_id', $request->user()->accountId())->latest('period')->paginate(12);

        return response()->json([
            'data' => $invoices->getCollection()->map(fn (ClientInvoice $i) => $this->summary($i))->all(),
            'meta' => ['page' => $invoices->currentPage(), 'per_page' => $invoices->perPage(), 'total' => $invoices->total(), 'last_page' => $invoices->lastPage()],
        ]);
    }

    public function show(Request $request, string $number): JsonResponse
    {
        $invoice = ClientInvoice::query()
            ->where('client_account_id', $request->user()->accountId())
            ->where('number', mb_strtoupper($number))
            ->with(['client', 'orders.stops'])
            ->firstOrFail();

        return response()->json(['data' => [
            ...$this->summary($invoice),
            'client' => ['name' => $invoice->client->name, 'phone' => $invoice->client->phone, 'email' => $invoice->client->email],
            'orders' => $invoice->orders->map(fn ($o) => [
                'tracking_id' => $o->tracking_id,
                'delivered_at' => $o->delivered_at?->timezone('Asia/Baku')->toIso8601String(),
                'from' => $o->stops->firstWhere('kind', 'pickup')?->address,
                'to' => $o->stops->where('kind', 'dropoff')->pluck('address')->implode(' → '),
                'vehicle' => $o->vehicle->label(),
                'payment_method' => $o->payment_method,
                'total' => $o->total,
            ])->all(),
        ]]);
    }

    private function summary(ClientInvoice $i): array
    {
        return [
            'number' => $i->number,
            'period' => $i->period->format('Y-m'),
            'orders_count' => $i->orders_count,
            'total' => $i->total,
            'totals_by_method' => $i->totals_by_method,
            'issued_at' => $i->issued_at->timezone('Asia/Baku')->toIso8601String(),
        ];
    }
}
