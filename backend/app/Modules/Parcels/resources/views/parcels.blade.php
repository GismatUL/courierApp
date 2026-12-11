{{-- Laid out like the old system's parcel list (sistem.kuryer.net/admin/parcel/index): filters, toolbar, row menus. --}}
@php($exportFilters = array_filter(['dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'status' => $status, 'merchant' => $merchantId, 'shops' => $shopIds, 'hub' => $hubId, 'courier' => $courierId, 'invoice' => $invoice, 'address' => $address, 'q' => $search, 'by' => $createdBy]))
<div class="flex flex-col gap-5">
    <x-admin.filters>
        <x-admin.field label="Tarixdən" for="f-from" class="w-full sm:w-40"><x-admin.input id="f-from" type="date" wire:model.live="dateFrom" /></x-admin.field>
        <x-admin.field label="Tarixədək" for="f-to" class="w-full sm:w-40"><x-admin.input id="f-to" type="date" wire:model.live="dateTo" /></x-admin.field>
        <x-admin.field label="Status" for="f-status" class="w-full sm:w-56">
            <x-admin.select id="f-status" wire:model.live="status" placeholder="Seç Status">
                @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Partnyor" for="f-merchant" class="w-full sm:w-52">
            <x-admin.select id="f-merchant" wire:model.live="merchantId" placeholder="Partnyor seçin">
                @foreach ($merchants as $m)<option value="{{ $m->id }}">{{ $m->business_name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        @if ($shops->isNotEmpty())
            <x-admin.field label="Partnyor filialı" for="f-shops" class="w-full sm:w-48">
                <x-admin.select id="f-shops" wire:model.live="shopIds" multiple size="3">
                    @foreach ($shops as $shop)<option value="{{ $shop->id }}">{{ $shop->name }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
        @endif
        <x-admin.field label="Filial" for="f-hub" class="w-full sm:w-48">
            <x-admin.select id="f-hub" wire:model.live="hubId" placeholder="Filial Seçin">
                @foreach ($hubs as $hub)<option value="{{ $hub->id }}">{{ $hub->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Kuryer" for="f-courier" class="w-full sm:w-48">
            <x-admin.select id="f-courier" wire:model.live="courierId" placeholder="Seç Kuryer">
                @foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->user->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Qaimə nömrəsi" for="f-invoice" class="w-full sm:w-44"><x-admin.input id="f-invoice" wire:model.live.debounce.300ms="invoice" placeholder="Qaimə nömrəsi" /></x-admin.field>
        <x-admin.field label="Ünvan" for="f-address" class="w-full sm:w-48"><x-admin.input id="f-address" wire:model.live.debounce.300ms="address" placeholder="Ünvan..." /></x-admin.field>
        <x-admin.field label="Ümumi axtarış" for="f-q" class="w-full sm:w-52"><x-admin.input id="f-q" wire:model.live.debounce.300ms="search" placeholder="Ümumi axtarış..." /></x-admin.field>
        <x-admin.field label="Operator" for="f-by" class="w-full sm:w-44">
            <x-admin.select id="f-by" wire:model.live="createdBy" placeholder="Seç">
                @foreach ($creators as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
    </x-admin.filters>

    <section class="flex flex-col gap-3 print:gap-1">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold">Paket</h2>
                <p class="text-sm text-muted">{{ count($selected) }} seçilib · cəmi {{ $parcels->total() }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 print:hidden">
                @can('parcel_read')<x-admin.button variant="secondary" size="sm" :href="route('admin.parcels.export', $exportFilters)">Excel Table</x-admin.button>@endcan
                @if ($this->can('status'))
                    <select aria-label="Kütləni Seçin" class="rounded-xl border border-line bg-white px-2.5 py-1.5 text-xs font-semibold text-ink outline-none focus:border-brand"
                            x-on:change="if ($event.target.value) { $wire.bulkAction($event.target.value); $event.target.value = '' }">
                        <option value="">Kütləni Seçin</option>
                        @foreach ($bulkMenu as $action => $label)<option value="{{ $action }}">{{ $label }}</option>@endforeach
                    </select>
                    <x-admin.button variant="secondary" size="sm" wire:click="bulk">Toplu əməliyyat / skan</x-admin.button>
                @endif
                <x-admin.button variant="secondary" size="sm" wire:click="printSelected" :disabled="! $selected"><x-admin.icon name="printer" class="size-4" /> Etiket Çap Et</x-admin.button>
                @if ($this->can('create'))
                    <x-admin.button variant="secondary" size="sm" :href="route('admin.parcels.import')" wire:navigate><x-admin.icon name="plus" class="size-4" /> Import Excel</x-admin.button>
                    <x-admin.button size="sm" :href="route('admin.parcels.create')" wire:navigate><x-admin.icon name="plus" class="size-4" /> Əlavə Et</x-admin.button>
                @endif
                <x-admin.button variant="secondary" size="sm" type="button" x-on:click="window.print()"><x-admin.icon name="printer" class="size-4" /> Çap</x-admin.button>
            </div>
        </div>

        <x-admin.table :empty="$parcels->isEmpty()">
            <x-slot:head>
                <th class="px-3 py-3 print:hidden">
                    <input type="checkbox" class="size-4 accent-brand" aria-label="Hamısını seç"
                           x-on:change="$wire.set('selected', $event.target.checked ? @js($parcels->pluck('id')->all()) : [])">
                </th>
                <th class="px-3 py-3 print:hidden">Fəaliyyətlər</th>
                <th class="px-3 py-3">Qaimə nömrəsi</th>
                <th class="px-3 py-3">Partnyor</th>
                <th class="px-3 py-3">Qəbul edənin məlumatı</th>
                <th class="px-3 py-3">Məbləğ</th>
                <th class="px-3 py-3 print:hidden">Status yeniləməsi</th>
                <th class="px-3 py-3">Zona</th>
                <th class="px-3 py-3">Status</th>
                <th class="px-3 py-3">Kuryer</th>
                <th class="px-3 py-3 print:hidden">Çatdırılma sübutu</th>
            </x-slot:head>

            @foreach ($parcels as $parcel)
                @php($editable = $parcel->status->value === 1)
                @php($statusActions = $actionsByStatus[$parcel->status->value])
                <tr wire:key="parcel-{{ $parcel->id }}" class="align-top hover:bg-surface/50">
                    <td class="px-3 py-3 print:hidden"><input type="checkbox" value="{{ $parcel->id }}" wire:model.live="selected" class="size-4 accent-brand" aria-label="{{ $parcel->tracking_id }} seç"></td>
                    <td class="px-3 py-3 print:hidden">
                        <x-parcels::menu label="Fəaliyyətlər">
                            <x-parcels::menu-item :href="route('admin.parcels.show', $parcel).'#jurnal'">Paket Jurnalları</x-parcels::menu-item>
                            <x-parcels::menu-item :href="route('admin.parcels.labels', ['ids' => $parcel->id])" target="_blank">Etiket Çap Et</x-parcels::menu-item>
                            <x-parcels::menu-item :href="route('admin.parcels.show', $parcel)" wire:navigate>Bax</x-parcels::menu-item>
                            @if ($this->can('update'))
                                <x-parcels::menu-item :href="route('admin.parcels.edit', $parcel)" wire:navigate :disabled="! $editable"
                                    :title="$editable ? null : 'Yalnız «Gözləmədə» statusundakı paket redaktə edilir'">Redaktə et</x-parcels::menu-item>
                            @endif
                            @if ($this->can('delete'))
                                <x-parcels::menu-item wire:click="confirmDelete({{ $parcel->id }})" :disabled="! $editable" danger
                                    :title="$editable ? null : 'Yalnız «Gözləmədə» statusundakı paket silinir'">Sil</x-parcels::menu-item>
                            @endif
                        </x-parcels::menu>
                    </td>
                    <td class="px-3 py-3">
                        <a href="{{ route('admin.parcels.show', $parcel) }}" wire:navigate class="font-mono text-xs font-semibold text-brand hover:underline">{{ $parcel->tracking_id }}</a>
                        <p class="font-mono text-xs text-muted">{{ $parcel->invoice_no }}{{ $parcel->merchant_invoice_no ? ' · '.$parcel->merchant_invoice_no : '' }}</p>
                    </td>
                    <td class="px-3 py-3">
                        <p class="font-medium">{{ $parcel->merchant->business_name }}</p>
                        @if ($parcel->shop)<p class="max-w-48 text-xs text-muted">{{ $parcel->shop->name }}</p>@endif
                    </td>
                    <td class="px-3 py-3">
                        <p class="font-medium">{{ $parcel->customer_name }}</p>
                        <p class="text-xs text-muted">{{ $parcel->customer_phone }}</p>
                        <p class="max-w-56 truncate text-xs text-muted" title="{{ $parcel->customer_address }}">{{ $parcel->customer_address }}</p>
                    </td>
                    <td class="px-3 py-3 whitespace-nowrap text-xs">
                        <p class="text-sm font-semibold">{{ $parcel->delivery_charge }} ₼</p>
                        <p class="text-muted">Miqdar: {{ $parcel->parcel_count }}</p>
                        <p class="text-muted">Ümumi Məbləğ: {{ $parcel->cash_collection }} ₼</p>
                        <p @class(['text-muted' => $parcel->scanned_count < $parcel->parcel_count, 'text-emerald-700' => $parcel->scanned_count >= $parcel->parcel_count])>Oxudulma: {{ $parcel->scanned_count }}/{{ $parcel->parcel_count }}</p>
                    </td>
                    <td class="px-3 py-3 print:hidden">
                        @if ($this->can('status') && ($statusActions || $parcel->last_action))
                            <x-parcels::menu label="Status" variant="secondary">
                                @foreach ($statusActions as $action => $label)
                                    <x-parcels::menu-item wire:click="$dispatch('parcel-action', { parcelId: {{ $parcel->id }}, preset: '{{ $action }}' })">{{ $label }}</x-parcels::menu-item>
                                @endforeach
                                @if ($parcel->last_action)
                                    @if ($statusActions)<div class="my-1 border-t border-line"></div>@endif
                                    <x-parcels::menu-item danger wire:click="undo({{ $parcel->id }})" wire:confirm="{{ \App\Modules\Parcels\Workflow\ParcelActions::undoLabel($parcel->last_action) }}?">{{ \App\Modules\Parcels\Workflow\ParcelActions::undoLabel($parcel->last_action) }}</x-parcels::menu-item>
                                @endif
                            </x-parcels::menu>
                        @endif
                    </td>
                    <td class="px-3 py-3">{{ $parcel->zone->name }}</td>
                    <td class="px-3 py-3">
                        <x-parcels::status-badge :status="$parcel->status" />
                        <p class="mt-1 text-xs text-muted">Yeniləndi: {{ $parcel->status_updated_at?->timezone('Asia/Baku')->format('d.m.Y H:i') }}</p>
                        @if ($parcel->rejectReason)<p class="text-xs text-brand">{{ $parcel->rejectReason->name }}</p>@endif
                    </td>
                    <td class="px-3 py-3">{{ $parcel->deliveryMan?->user->name ?? '—' }}</td>
                    <td class="px-3 py-3 print:hidden">
                        <div class="flex flex-col items-start gap-1 text-xs">
                            @if ($parcel->proof_exists)
                                <a href="{{ route('admin.parcels.show', $parcel) }}#subut" class="font-medium text-brand hover:underline">View</a>
                            @endif
                            <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('parcel.location', ['parcel' => $parcel->tracking_id]) }}" target="_blank" rel="noopener"
                               class="font-medium text-brand hover:underline" title="Müştərinin xəritədə ünvanı dəqiqləşdirdiyi səhifə">Change Location</a>
                            @if ($parcel->map_status === 1)<span class="text-emerald-700">Müştəri təsdiqləyib</span>@endif
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($parcels->hasPages())
                <x-slot:footer><div class="print:hidden">{{ $parcels->links() }}</div></x-slot:footer>
            @endif
        </x-admin.table>
    </section>

    <x-admin.confirm-delete />
    <livewire:parcels-action-panel />
</div>
