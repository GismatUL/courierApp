<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Faktura {{ $invoice->invoice_no }} — {{ $invoice->merchant->business_name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Inter, system-ui, sans-serif; color: #242325; background: #f7f6f5; font-size: 10pt; }
        .toolbar { display: flex; justify-content: center; padding: 16px; }
        .toolbar button { border: 0; border-radius: 12px; background: #c72127; color: #fff; font: 600 14px/1 inherit; padding: 12px 20px; cursor: pointer; }
        .sheet { width: 210mm; min-height: 297mm; margin: 0 auto 16px; padding: 12mm; background: #fff; }
        .brand { font: 700 12pt/1 inherit; color: #c72127; letter-spacing: 1px; }
        .meta { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4mm; margin: 6mm 0; }
        .meta span { display: block; color: #686468; font-size: 8pt; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #242325; padding: 2mm; text-align: left; vertical-align: top; }
        th { background: #f7f6f5; font-size: 8.5pt; }
        .num { text-align: right; white-space: nowrap; }
        .mono { font-family: ui-monospace, monospace; }
        tfoot td { font-weight: 700; }
        @media print { body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; padding: 0; } @page { size: A4; margin: 12mm; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Çap et</button></div>
    <div class="sheet">
        <div class="brand">KURYER.NET</div>
        <h1 style="margin: 2mm 0 0; font-size: 14pt;">Faktura {{ $invoice->invoice_no }}</h1>
        <div class="meta">
            <div><span>Partnyor</span>{{ $invoice->merchant->business_name }}</div>
            <div><span>Faktura tarixi</span>{{ $invoice->date->format('d.m.Y') }}</div>
            <div><span>Dövr</span>{{ $invoice->period_to->format('d.m.Y') }}-dək</div>
            <div><span>Status</span>{{ $invoice->status->label() }}@if ($invoice->paid_at) · {{ $invoice->paid_at->timezone('Asia/Baku')->format('d.m.Y') }}@endif</div>
        </div>
        <table>
            <thead>
                <tr><th>#</th><th>İzləmə kodu</th><th>Müştəri</th><th>Status</th><th class="num">Toplanan</th><th class="num">Haqq</th><th class="num">Ödəniləcək</th></tr>
            </thead>
            <tbody>
                @foreach ($invoice->parcels as $i => $parcel)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td class="mono">{{ $parcel->tracking_id }}</td>
                        <td>{{ $parcel->customer_name }}</td>
                        <td>{{ $parcel->status->label() }}</td>
                        <td class="num">{{ number_format((float) $parcel->pivot->collected, 2) }}</td>
                        <td class="num">{{ number_format((float) $parcel->pivot->charge, 2) }}</td>
                        <td class="num">{{ number_format((float) $parcel->pivot->collected - (float) $parcel->pivot->charge, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">Cəmi ({{ $invoice->parcels->count() }} paket), ₼</td>
                    <td class="num">{{ number_format((float) $invoice->cash_collection, 2) }}</td>
                    <td class="num">{{ number_format((float) $invoice->total, 2) }}</td>
                    <td class="num">{{ number_format((float) $invoice->payable, 2) }}</td>
                </tr>
            </tfoot>
        </table>
        @if ($invoice->note)<p style="margin-top: 6mm;">Qeyd: {{ $invoice->note }}</p>@endif
    </div>
</body>
</html>
