<div class="flex flex-col gap-5">
    <x-warehouse::tabs />

    <x-admin.page-header description="Kuryerlərin çatdırılmalar üzrə topladığı məbləğlər (yalnız baxış)." />

    <x-admin.filters>
        <x-admin.field label="Tarixdən" for="f-from" class="w-full sm:w-40"><x-admin.input id="f-from" type="date" wire:model.live="dateFrom" /></x-admin.field>
        <x-admin.field label="Tarixədək" for="f-to" class="w-full sm:w-40"><x-admin.input id="f-to" type="date" wire:model.live="dateTo" /></x-admin.field>
        <x-admin.field label="Kuryer" for="f-courier" class="w-full sm:w-52">
            <x-admin.select id="f-courier" wire:model.live="courierId" placeholder="Hamısı">
                @foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->user->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
    </x-admin.filters>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach (['Çatdırılma' => $totals->deliveries, 'Çatdırılma haqqı' => number_format($totals->fees, 2).' ₼', 'Nağd' => number_format($totals->cash, 2).' ₼', 'Postterminal' => number_format($totals->pos, 2).' ₼', 'Kart' => number_format($totals->card, 2).' ₼'] as $label => $value)
            <div class="rounded-2xl border border-line bg-white p-4">
                <p class="text-xs font-semibold uppercase text-muted">{{ $label }}</p>
                <p class="mt-1 text-xl font-bold">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <x-admin.table :empty="$rows->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Kuryer</th>
            <th class="px-4 py-3">İzləmə</th>
            <th class="px-4 py-3 text-right">Çatdırılma haqqı</th>
            <th class="px-4 py-3 text-right">Nağd</th>
            <th class="px-4 py-3 text-right">Postterminal</th>
            <th class="px-4 py-3 text-right">Kart</th>
            <th class="px-4 py-3">Qeyd</th>
            <th class="px-4 py-3">Tarix</th>
        </x-slot:head>
        @foreach ($rows as $row)
            <tr wire:key="st-{{ $row->id }}">
                <td class="px-4 py-3">{{ $names[$row->delivery_man_id] ?? '—' }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $row->tracking_id }}</td>
                <td class="px-4 py-3 text-right">{{ number_format($row->delivery_charge * $row->parcel_count, 2) }}</td>
                <td class="px-4 py-3 text-right">{{ number_format($row->cash_pay, 2) }}</td>
                <td class="px-4 py-3 text-right">{{ number_format($row->pos_pay, 2) }}</td>
                <td class="px-4 py-3 text-right">{{ number_format($row->card_pay, 2) }}</td>
                <td class="px-4 py-3 text-xs text-muted">{{ $row->note }}</td>
                <td class="px-4 py-3 text-xs">{{ $row->created_at?->timezone('Asia/Baku')->format('d.m.Y H:i') }}</td>
            </tr>
        @endforeach
        @if ($rows->hasPages())
            <x-slot:footer>{{ $rows->links() }}</x-slot:footer>
        @endif
    </x-admin.table>
</div>
