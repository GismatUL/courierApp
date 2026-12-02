<div class="flex flex-col gap-5">
    <x-warehouse::tabs />

    <x-admin.page-header description="Anbardakı paketi skan edin: paket zonasının boş yeri olan ilk qutusuna yerləşdirilir və qutu aşağıda göstərilir." />

    <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-4">
        <x-warehouse::scan-field id="sort-scan" action="sort" />
    </div>

    @if ($recent)
        @php($last = $recent[0])
        <div @class(['rounded-2xl border p-6 text-center', 'border-emerald-300 bg-emerald-50' => $last['ok'], 'border-brand/30 bg-brand-surface' => ! $last['ok']]) role="status">
            @if ($last['ok'])
                <p class="text-sm text-muted">{{ $last['code'] }} paketini qoyun:</p>
                <p class="mt-1 text-4xl font-bold">{{ $last['shelf'] }}</p>
                <p class="font-mono text-lg text-muted">{{ $last['shelfCode'] }}</p>
            @else
                <p class="text-lg font-semibold text-brand">{{ $last['message'] }}</p>
            @endif
        </div>

        <x-admin.table>
            <x-slot:head>
                <th class="px-4 py-3">İzləmə kodu</th>
                <th class="px-4 py-3">Nəticə</th>
            </x-slot:head>
            @foreach ($recent as $i => $row)
                <tr wire:key="r-{{ $i }}-{{ $row['code'] }}">
                    <td class="px-4 py-2 font-mono text-xs">{{ $row['code'] }}</td>
                    <td @class(['px-4 py-2 text-sm', 'text-brand' => ! $row['ok']])>{{ $row['ok'] ? $row['shelf'].' ('.$row['shelfCode'].')' : $row['message'] }}</td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
</div>
