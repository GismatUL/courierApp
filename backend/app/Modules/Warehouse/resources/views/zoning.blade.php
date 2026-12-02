<div class="flex flex-col gap-5">
    <x-warehouse::tabs />

    <x-admin.page-header description="Kuryerə verilməmiş paketlərin zonasını dəyişin: zona seçib izləmə kodunu skan edin və ya cədvəldən seçib toplu zonalayın.">
        <x-admin.button variant="secondary" wire:click="$set('bulkOpen', true)" :disabled="! $selected">Toplu zonala ({{ count($selected) }})</x-admin.button>
    </x-admin.page-header>

    <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-4">
        <x-admin.field label="Zona" for="z-zone" class="w-full sm:w-52" required>
            <x-admin.select id="z-zone" wire:model="zoneId" placeholder="Seçin">
                @foreach ($zones as $zone)<option value="{{ $zone->id }}">{{ $zone->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-warehouse::scan-field id="z-scan" action="zoneOne" />
    </div>

    <x-admin.filters>
        <x-admin.field label="Axtarış" for="f-q" class="w-full sm:w-56"><x-admin.input id="f-q" wire:model.live.debounce.300ms="search" placeholder="İzləmə kodu, ünvan" /></x-admin.field>
        <x-admin.field label="Hazırkı zona" for="f-zone" class="w-full sm:w-52">
            <x-admin.select id="f-zone" wire:model.live="filterZoneId" placeholder="Hamısı">
                @foreach ($zones as $zone)<option value="{{ $zone->id }}">{{ $zone->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$parcels->isEmpty()">
        <x-slot:head>
            <th class="px-3 py-3"><span class="sr-only">Seç</span></th>
            <th class="px-3 py-3">Qaimə №</th>
            <th class="px-3 py-3">Qəbul edən</th>
            <th class="px-3 py-3">Partnyor</th>
            <th class="px-3 py-3">Ünvan</th>
            <th class="px-3 py-3">Növ</th>
            <th class="px-3 py-3">Zona</th>
            <th class="px-3 py-3">Status</th>
        </x-slot:head>
        @foreach ($parcels as $parcel)
            <tr wire:key="z-{{ $parcel->id }}" class="align-top hover:bg-surface/50">
                <td class="px-3 py-3"><input type="checkbox" value="{{ $parcel->id }}" wire:model.live="selected" class="size-4 accent-brand" aria-label="{{ $parcel->tracking_id }} seç"></td>
                <td class="px-3 py-3"><span class="font-mono text-xs font-semibold">{{ $parcel->tracking_id }}</span><p class="text-xs text-muted">№ {{ $parcel->invoice_no }}</p></td>
                <td class="px-3 py-3">{{ $parcel->customer_name }}</td>
                <td class="px-3 py-3">{{ $parcel->merchant->business_name }}</td>
                <td class="px-3 py-3 text-xs">
                    {{ $parcel->customer_address }}
                    <a href="https://www.google.com/maps?q={{ $parcel->latitude }},{{ $parcel->longitude }}" target="_blank" rel="noopener noreferrer" class="block text-brand hover:underline">Xəritədə bax</a>
                </td>
                <td class="px-3 py-3">{{ $parcel->packageType->name }}</td>
                <td class="px-3 py-3 font-medium">{{ $parcel->zone->name }}</td>
                <td class="px-3 py-3"><x-parcels::status-badge :status="$parcel->status" /></td>
            </tr>
        @endforeach
        @if ($parcels->hasPages())
            <x-slot:footer>{{ $parcels->links() }}</x-slot:footer>
        @endif
    </x-admin.table>

    <x-admin.modal wire:model="bulkOpen" title="Toplu zonala">
        <form wire:submit="zoneSelected" class="flex flex-col gap-4">
            <p class="text-sm text-muted">{{ count($selected) }} paket seçilib.</p>
            <x-admin.field label="Yeni zona" for="bz-zone" error="bulkZoneId" required>
                <x-admin.select id="bz-zone" wire:model="bulkZoneId" placeholder="Seçin" :invalid="$errors->has('bulkZoneId')">
                    @foreach ($zones as $zone)<option value="{{ $zone->id }}">{{ $zone->name }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            @error('selected')<p class="text-sm text-brand">{{ $message }}</p>@enderror
            <div class="flex justify-end gap-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit">Zonala</x-admin.button>
            </div>
        </form>
    </x-admin.modal>
</div>
