<div class="flex flex-col gap-5">
    <x-warehouse::tabs />

    <x-admin.page-header :description="$shelf->name.' ('.$shelf->code.') · '.$shelf->zone->name.' · '.$parcels->total().' paket'">
        <x-admin.button variant="secondary" :href="route('admin.panel.boxes', ['zone' => $shelf->zone_id])" wire:navigate>Qutulara qayıt</x-admin.button>
        <x-admin.button variant="secondary" :href="route('admin.panel.boxes.export', ['shelf' => $shelf] + array_filter(['map_status' => $mapStatus]))">Excel</x-admin.button>
    </x-admin.page-header>

    <x-admin.filters>
        <x-admin.field label="Ünvan təsdiqi" for="f-map" class="w-full sm:w-52">
            <x-admin.select id="f-map" wire:model.live="mapStatus" placeholder="Hamısı">
                <option value="1">Təsdiqlənmiş</option>
                <option value="2">Təsdiqlənməmiş</option>
            </x-admin.select>
        </x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$parcels->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Qaimə №</th>
            <th class="px-4 py-3">Qəbul edən</th>
            <th class="px-4 py-3">Partnyor</th>
            <th class="px-4 py-3">Zona</th>
            <th class="px-4 py-3">Ünvan təsdiqi</th>
        </x-slot:head>
        @foreach ($parcels as $parcel)
            <tr wire:key="bp-{{ $parcel->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3"><span class="font-mono text-xs font-semibold">{{ $parcel->tracking_id }}</span><p class="text-xs text-muted">№ {{ $parcel->invoice_no }}</p></td>
                <td class="px-4 py-3"><p class="font-medium">{{ $parcel->customer_name }}</p><p class="text-xs text-muted">{{ $parcel->customer_address }}</p></td>
                <td class="px-4 py-3">{{ $parcel->merchant->business_name }}</td>
                <td class="px-4 py-3">{{ $parcel->zone->name }}</td>
                <td class="px-4 py-3">{{ $parcel->map_status === 1 ? 'Təsdiqlənmiş' : 'Təsdiqlənməmiş' }}</td>
            </tr>
        @endforeach
        @if ($parcels->hasPages())
            <x-slot:footer>{{ $parcels->links() }}</x-slot:footer>
        @endif
    </x-admin.table>
</div>
