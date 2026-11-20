<div class="flex flex-col gap-5">
    <x-warehouse::tabs />

    <x-admin.page-header description="Zonanın qutuları: paketi qutuya qəbul et, qutunu kuryerə təyin et, etiket çap et." />

    @can('parcel_shelf')
        <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-4">
            <x-admin.field label="Qutu kodu" for="box-code" class="w-full sm:w-40" required>
                <x-admin.input id="box-code" wire:model="shelfCode" autocomplete="off" class="font-mono uppercase" />
            </x-admin.field>
            <x-warehouse::scan-field id="box-scan" action="accept" label="Paket: izləmə kodu (Enter)" />
            <label class="inline-flex items-center gap-2 pb-2.5 text-sm"><input type="checkbox" wire:model="transfer" class="size-4 accent-brand"> Başqa qutudadırsa köçür</label>
        </div>
    @endcan

    <x-admin.filters>
        <x-admin.field label="Zona" for="f-zone" class="w-full sm:w-56" required>
            <x-admin.select id="f-zone" wire:model.live="zoneId" placeholder="Seçin">
                @foreach ($zones as $zone)<option value="{{ $zone->id }}">{{ $zone->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
    </x-admin.filters>

    @if ($zoneId === '')
        <p class="rounded-2xl border border-line bg-white px-6 py-10 text-center text-sm text-muted">Qutuları görmək üçün zona seçin.</p>
    @else
        <x-admin.table :empty="$shelves->isEmpty()">
            <x-slot:head>
                <th class="px-4 py-3">Ad</th>
                <th class="px-4 py-3">Kod</th>
                <th class="px-4 py-3">Zona</th>
                <th class="px-4 py-3">Bağlama sayı</th>
                <th class="px-4 py-3 text-right">Fəaliyyət</th>
            </x-slot:head>
            @foreach ($shelves as $shelf)
                <tr wire:key="box-{{ $shelf->id }}" class="hover:bg-surface/50">
                    <td class="px-4 py-3 font-semibold">{{ $shelf->name }} @unless ($shelf->status)<span class="text-xs text-muted">(passiv)</span>@endunless</td>
                    <td class="px-4 py-3 font-mono">{{ $shelf->code }}</td>
                    <td class="px-4 py-3">{{ $shelf->zone->name }}</td>
                    <td class="px-4 py-3">{{ $shelf->parcels_count }}{{ $shelf->limit !== null ? ' / '.$shelf->limit : '' }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-1">
                            @can('shelf_assing')
                                <x-admin.button size="sm" wire:click="openAssign({{ $shelf->id }})" :disabled="! $shelf->parcels_count">Təyin et</x-admin.button>
                            @endcan
                            <x-admin.button variant="secondary" size="sm" :href="route('admin.panel.boxes.show', $shelf)" wire:navigate>Bax</x-admin.button>
                            @can('shelf_read')
                                <x-admin.button variant="ghost" size="sm" :href="route('admin.shelves.label', $shelf)" target="_blank" aria-label="Etiket çap et"><x-admin.icon name="printer" class="size-4" /></x-admin.button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif

    <x-admin.modal wire:model="assigning" :title="'Qutunu kuryerə təyin et'.($assignShelf ? ': '.$assignShelf->name : '')" max-width="max-w-3xl">
        <form wire:submit="assign" class="flex flex-col gap-4">
            <x-admin.field label="Kuryer" for="as-courier" error="courierId" required>
                <x-admin.select id="as-courier" wire:model="courierId" placeholder="Seçin" :invalid="$errors->has('courierId')">
                    @foreach ($couriers as $courier)<option value="{{ $courier->id }}">{{ $courier->user->name }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            @error('assignIds')<p class="text-sm text-brand">{{ $message }}</p>@enderror
            <div class="max-h-80 overflow-y-auto rounded-xl border border-line">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface/60 text-xs font-semibold uppercase text-muted">
                        <tr><th class="px-3 py-2"><span class="sr-only">Seç</span></th><th class="px-3 py-2">İzləmə</th><th class="px-3 py-2">Müştəri</th><th class="px-3 py-2">Zona</th><th class="px-3 py-2">Ünvan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($assignParcels as $p)
                            <tr wire:key="ap-{{ $p->id }}" @class(['bg-brand-surface' => isset($failed[$p->tracking_id])]) title="{{ $failed[$p->tracking_id] ?? '' }}">
                                <td class="px-3 py-2"><input type="checkbox" value="{{ $p->id }}" wire:model="assignIds" class="size-4 accent-brand" aria-label="{{ $p->tracking_id }}"></td>
                                <td class="px-3 py-2 font-mono text-xs">{{ $p->tracking_id }}</td>
                                <td class="px-3 py-2">{{ $p->customer_name }}</td>
                                <td class="px-3 py-2">{{ $p->zone->name }}</td>
                                <td class="px-3 py-2 text-xs text-muted">{{ $p->customer_address }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($failed)
                <ul class="rounded-[10px] bg-brand-surface px-3 py-2 text-xs text-brand">
                    @foreach ($failed as $code => $reason)<li><b class="font-mono">{{ $code }}</b>: {{ $reason }}</li>@endforeach
                </ul>
            @endif
            <div class="flex justify-end gap-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="assign">Təyin et</x-admin.button>
            </div>
        </form>
    </x-admin.modal>
</div>
