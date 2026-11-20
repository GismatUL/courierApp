<div class="flex flex-col gap-5">
    <x-warehouse::tabs />

    <x-admin.page-header :description="$definition['label'].': '.collect($definition['statuses'])->map->label()->implode(', ').'.'">
        <x-admin.button variant="secondary" :href="$exportUrl">Excel</x-admin.button>
    </x-admin.page-header>

    @if ($tab === 'warehouse' || $tab === 'lost')
        <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-4">
            @if ($tab === 'warehouse')
                <x-admin.field label="Anbar (mərkəz)" for="scan-hub" class="w-full sm:w-52">
                    <x-admin.select id="scan-hub" wire:model="hubId" placeholder="Seçin">
                        @foreach ($hubs as $hub)<option value="{{ $hub->id }}">{{ $hub->name }}</option>@endforeach
                    </x-admin.select>
                </x-admin.field>
            @endif
            <x-warehouse::scan-field id="panel-scan" action="submitScan" :label="$tab === 'warehouse' ? 'Anbara qəbul: izləmə kodu (Enter)' : 'İtirilmiş kimi qeyd et: izləmə kodu (Enter)'" />
        </div>
    @endif

    <x-admin.filters>
        <x-admin.field label="Axtarış" for="f-q" class="w-full sm:w-52"><x-admin.input id="f-q" wire:model.live.debounce.300ms="search" placeholder="İzləmə kodu, ad, telefon" /></x-admin.field>
        <x-admin.field :label="$definition['dateLabel']" for="f-date" class="w-full sm:w-44"><x-admin.input id="f-date" type="date" wire:model.live="date" /></x-admin.field>
        <x-admin.field label="Kuryer" for="f-courier" class="w-full sm:w-44">
            <x-admin.select id="f-courier" wire:model.live="courierId" placeholder="Hamısı">
                @foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->user->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        @if (count($definition['statuses']) > 1)
            <x-admin.field label="Status" for="f-status" class="w-full sm:w-52">
                <x-admin.select id="f-status" wire:model.live="status" placeholder="Hamısı">
                    @foreach ($definition['statuses'] as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
        @endif
        <x-admin.field label="Say" for="f-per" class="w-full sm:w-24">
            <x-admin.select id="f-per" wire:model.live="perPage">
                @foreach (\App\Modules\Warehouse\Livewire\PanelList::PER_PAGE as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$parcels->isEmpty()">
        <x-slot:head>
            <th class="px-3 py-3">Qaimə №</th>
            <th class="px-3 py-3">Qəbul edən</th>
            <th class="px-3 py-3">Partnyor</th>
            <th class="px-3 py-3">Kuryer</th>
            @if ($tab === 'sorted')<th class="px-3 py-3">Rəf</th>@endif
            <th class="px-3 py-3 text-right">Çatdırılma qiyməti</th>
            <th class="px-3 py-3">Status</th>
            @if ($tab === 'returned')<th class="px-3 py-3">Qeyd (səbəb)</th>@endif
            @if ($tab === 'assigned')<th class="px-3 py-3 text-right">Fəaliyyət</th>@endif
        </x-slot:head>

        @foreach ($parcels as $parcel)
            <tr wire:key="p-{{ $parcel->id }}" class="align-top hover:bg-surface/50">
                <td class="px-3 py-3">
                    @can('parcel_read')
                        <a href="{{ route('admin.parcels.show', $parcel) }}" wire:navigate class="font-mono text-xs font-semibold hover:text-brand">{{ $parcel->tracking_id }}</a>
                    @else
                        <span class="font-mono text-xs font-semibold">{{ $parcel->tracking_id }}</span>
                    @endcan
                    <p class="text-xs text-muted">№ {{ $parcel->invoice_no }}</p>
                </td>
                <td class="px-3 py-3">
                    <p class="font-medium">{{ $parcel->customer_name }}</p>
                    <p class="text-xs text-muted">{{ $parcel->customer_phone }}</p>
                    <p class="max-w-56 truncate text-xs text-muted" title="{{ $parcel->customer_address }}">{{ $parcel->zone->name }} · {{ $parcel->customer_address }}</p>
                </td>
                <td class="px-3 py-3">{{ $parcel->merchant->business_name }}</td>
                <td class="px-3 py-3">{{ ($parcel->deliveryMan ?? $parcel->pickupman)?->user->name ?? '—' }}</td>
                @if ($tab === 'sorted')<td class="px-3 py-3">{{ $parcel->shelf?->name }} <span class="font-mono text-xs text-muted">{{ $parcel->shelf?->code }}</span></td>@endif
                <td class="px-3 py-3 text-right whitespace-nowrap">
                    <p class="font-semibold">{{ $parcel->delivery_charge }} ₼</p>
                    <p class="text-xs text-muted">Toplanmalı {{ $parcel->total }} ₼</p>
                </td>
                <td class="px-3 py-3">
                    <x-parcels::status-badge :status="$parcel->status" />
                    <p class="mt-1 text-xs text-muted">{{ $parcel->status_updated_at?->timezone('Asia/Baku')->format('d.m.Y H:i') }}</p>
                </td>
                @if ($tab === 'returned')<td class="px-3 py-3 text-sm">{{ $parcel->rejectReason?->name ?? '—' }}</td>@endif
                @if ($tab === 'assigned')
                    <td class="px-3 py-3">
                        <div class="flex flex-wrap justify-end gap-1">
                            @if ($parcel->status->value === 7)
                                <x-admin.button variant="secondary" size="sm" wire:click="$dispatch('parcel-action', { parcelId: {{ $parcel->id }}, only: 'out_for_delivery' })">Kuryerdədir</x-admin.button>
                            @endif
                            <x-admin.button size="sm" wire:click="$dispatch('parcel-action', { parcelId: {{ $parcel->id }}, only: 'delivered' })">Çatdırıldı</x-admin.button>
                            @can('deliveryman_panel_parcel_return')
                                <x-admin.button variant="danger" size="sm" wire:click="$dispatch('parcel-action', { parcelId: {{ $parcel->id }}, only: 'return_to_courier' })">Qaytarıldı</x-admin.button>
                            @endcan
                            @can('deliveryman_panel_change_deliveryman')
                                <x-admin.button variant="ghost" size="sm" wire:click="$dispatch('parcel-action', { parcelId: {{ $parcel->id }}, only: 'change_courier' })">Kuryer dəyiş</x-admin.button>
                            @endcan
                        </div>
                    </td>
                @endif
            </tr>
        @endforeach

        @if ($parcels->hasPages())
            <x-slot:footer>{{ $parcels->links() }}</x-slot:footer>
        @endif
    </x-admin.table>

    @if ($tab === 'assigned')<livewire:parcels-action-panel />@endif
</div>
