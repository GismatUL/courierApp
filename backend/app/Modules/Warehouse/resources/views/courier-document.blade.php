<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuryer sənədi — {{ $courier->user->name }} — {{ $day->format('d.m.Y') }}</title>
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
        .mono { font-family: ui-monospace, monospace; }
        .sign { width: 30mm; }
        @media print { body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; padding: 0; } @page { size: A4; margin: 12mm; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Çap et</button></div>
    <div class="sheet">
        <div class="brand">KURYER.NET</div>
        <h1 style="margin: 2mm 0 0; font-size: 14pt;">Kuryer təhvil vərəqi</h1>
        <div class="meta">
            <div><span>Courier / Agent</span>{{ $courier->user->name }}</div>
            <div><span>Count</span>{{ $parcels->count() }}</div>
            <div><span>Tarix</span>{{ $day->format('d.m.Y') }}</div>
            <div><span>Print date · By</span>{{ now('Asia/Baku')->format('d.m.Y H:i') }} · {{ auth()->user()->name }}</div>
        </div>
        <table>
            <thead>
                <tr><th>#</th><th>Tracking Number</th><th>Destination</th><th>Weight</th><th>COD</th><th>Delivery</th><th class="sign">Signature</th></tr>
            </thead>
            <tbody>
                @foreach ($parcels as $i => $parcel)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td class="mono">{{ $parcel->tracking_id }}</td>
                        <td>{{ $parcel->customer_name }}, {{ $parcel->customer_phone }}<br>{{ $parcel->customer_address }} ({{ $parcel->zone->name }})</td>
                        <td>{{ (float) $parcel->weight }} kq</td>
                        <td>{{ $parcel->total }} ₼</td>
                        <td>{{ $parcel->status->label() }}</td>
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</body>
</html>
