<div class="flex flex-col gap-5">
    <x-admin.page-header description="Saytdan verilən sürətli və planlı çatdırılmalar. Sifarişi açıb kuryer təyin edin və statusunu dəyişin.">
        @can('website_order_create')<x-admin.button href="{{ route('admin.website-orders.create') }}" wire:navigate><x-admin.icon name="plus" class="size-4" /> Yeni sifariş</x-admin.button>@endcan
        @if ($waiting > 0)
            <button type="button" wire:click="$set('status', 'searching')" class="rounded-xl bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-700">
                Kuryer gözləyən: {{ $waiting }}
            </button>
        @endif
    </x-admin.page-header>

    <x-admin.filters>
        <x-admin.field label="Status" for="f-status" class="w-full sm:w-44">
            <x-admin.select id="f-status" wire:model.live="status" placeholder="Hamısı">
                @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Nəqliyyat" for="f-vehicle" class="w-full sm:w-36">
            <x-admin.select id="f-vehicle" wire:model.live="vehicle" placeholder="Hamısı">
                @foreach ($vehicles as $v)<option value="{{ $v->value }}">{{ $v->label() }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Tarix" for="f-date" class="w-full sm:w-44">
            <x-admin.input id="f-date" type="date" wire:model.live="date" />
        </x-admin.field>
        <x-admin.field label="Axtarış" for="f-search" class="w-full sm:w-56">
            <x-admin.input id="f-search" wire:model.live.debounce.300ms="search" placeholder="Nömrə, ünvan, telefon…" />
        </x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$orders->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Sifariş</th>
            <th class="px-4 py-3">Tarix</th>
            <th class="px-4 py-3">Müştəri</th>
            <th class="px-4 py-3">Marşrut</th>
            <th class="px-4 py-3">Nəqliyyat</th>
            <th class="px-4 py-3">Kuryer</th>
            <th class="px-4 py-3">Məbləğ</th>
            <th class="px-4 py-3">Status</th>
        </x-slot:head>

        @foreach ($orders as $order)
            <tr wire:key="order-{{ $order->id }}" class="hover:bg-surface/50">
                <td class="whitespace-nowrap px-4 py-3">
                    <a href="{{ route('admin.website-orders.show', $order) }}" wire:navigate class="font-mono font-semibold text-brand hover:underline">#{{ $order->tracking_id }}</a>
                    @if ($order->mode === 'scheduled')<p class="text-xs text-muted">Planlı</p>@elseif ($order->mode === 'exact')<p class="text-xs text-muted">Dəqiq vaxt</p>@endif
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $order->created_at->timezone('Asia/Baku')->format('d.m.Y H:i') }}</td>
                <td class="px-4 py-3">{{ $order->client->name ?? $order->client->phone }}</td>
                <td class="max-w-72 px-4 py-3">
                    <p class="truncate" title="{{ $order->stops->pluck('address')->implode(' → ') }}">{{ $order->stops->first()?->address }} → {{ $order->stops->last()?->address }}</p>
                    <p class="text-xs text-muted">{{ number_format((float) $order->distance_km, 1, ',', '') }} km{{ $order->stops->count() > 2 ? ' · '.($order->stops->count() - 1).' ünvan' : '' }}</p>
                </td>
                <td class="px-4 py-3">{{ $order->vehicle->label() }}</td>
                <td class="px-4 py-3">{{ $order->courier?->user?->name ?? '—' }}</td>
                <td class="whitespace-nowrap px-4 py-3 font-semibold">{{ number_format((float) $order->total, 2, ',', ' ') }} ₼</td>
                <td class="px-4 py-3"><x-orders::status :status="$order->status" /></td>
            </tr>
        @endforeach

        <x-slot:footer>{{ $orders->links() }}</x-slot:footer>
    </x-admin.table>
</div>
