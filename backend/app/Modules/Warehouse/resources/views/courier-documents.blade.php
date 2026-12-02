<div class="flex flex-col gap-5">
    <x-warehouse::tabs />

    <x-admin.page-header description="Kuryerin günlük təhvil vərəqi: paket kuryerə verildikdə avtomatik yaranır." />

    <x-admin.filters>
        <x-admin.field label="Kuryer" for="f-courier" class="w-full sm:w-56">
            <x-admin.select id="f-courier" wire:model.live="courierId" placeholder="Hamısı">
                @foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->user->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$documents->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Kuryer</th>
            <th class="px-4 py-3">Tarix</th>
            <th class="px-4 py-3 text-right">Əməliyyat</th>
        </x-slot:head>
        @foreach ($documents as $doc)
            <tr wire:key="doc-{{ $doc->delivery_man_id }}-{{ $doc->day }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 font-medium">{{ $names[$doc->delivery_man_id] ?? '—' }}</td>
                <td class="px-4 py-3">{{ \Illuminate\Support\Carbon::parse($doc->day)->format('d.m.Y') }}</td>
                <td class="px-4 py-3 text-right">
                    <x-admin.button variant="secondary" size="sm" :href="route('admin.courier-documents.show', ['courier' => $doc->delivery_man_id, 'day' => \Illuminate\Support\Carbon::parse($doc->day)->toDateString()])" target="_blank">
                        <x-admin.icon name="printer" class="size-4" /> Çap ({{ $doc->parcels }})
                    </x-admin.button>
                </td>
            </tr>
        @endforeach
        @if ($documents->hasPages())
            <x-slot:footer>{{ $documents->links() }}</x-slot:footer>
        @endif
    </x-admin.table>
</div>
