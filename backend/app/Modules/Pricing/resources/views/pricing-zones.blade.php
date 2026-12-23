@assets
    @include('pricing::partials.zone-map-assets')
@endassets

<div class="flex flex-col gap-5">
    <x-admin.page-header description="Kalkulyator ünvanın düşdüyü zonanın tarifi ilə hesablayır: başlanğıc tarif + (məsafə − daxil olan km) × hər km. Ünvanlar fərqli zonalardadırsa, həmin marşrut üçün daha baha olan zonanın tarifi tətbiq olunur. Zonalar üst-üstə düşən yerdə səviyyəsi böyük olan zona işləyir. Heç bir zona çəkilməyibsə, «Tariflər» səhifəsindəki ümumi tariflər işləyir.">
        @can('website_guide_read')<x-admin.button variant="ghost" :href="route('admin.website.guide').'#zonalar'"><x-admin.icon name="book-open" class="size-4" /> Təlimat</x-admin.button>@endcan
        <x-admin.button variant="secondary" :href="route('admin.tariffs.index')" wire:navigate><x-admin.icon name="table" class="size-4" /> Ümumi tariflər</x-admin.button>
        @if ($this->can('create'))<x-admin.button wire:click="create"><x-admin.icon name="plus" class="size-4" /> Yeni zona</x-admin.button>@endif
    </x-admin.page-header>

    <section wire:key="overview-{{ md5(json_encode($mapZones)) }}" class="overflow-hidden rounded-2xl border border-line bg-white">
        <div wire:ignore x-data="kuryerZoneMap({ area: '', others: @js($mapZones), editable: false })">
            <div x-ref="map" class="relative z-0 h-[460px] w-full" role="application" aria-label="Qiymət zonalarının xəritəsi"></div>
        </div>
        @if ($zones->whereNull('geojson')->isNotEmpty())
            <p class="border-t border-line px-4 py-2.5 text-sm text-muted">
                Xəritədə çəkilməmiş zonalar: {{ $zones->whereNull('geojson')->pluck('name')->join(', ') }}. Bu zonalar qiymətə təsir etmir.
            </p>
        @endif
    </section>

    <x-admin.table :empty="$zones->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Zona</th>
            <th class="px-4 py-3">Səviyyə</th>
            <th class="px-4 py-3">Xəritə</th>
            <th class="px-4 py-3">Nəqliyyat tarifləri</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($zones as $zone)
            <tr wire:key="pzone-{{ $zone->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3">
                    <span class="inline-flex items-center gap-2 font-semibold">
                        <span class="size-3 shrink-0 rounded-full" style="background: {{ $zone->color }}"></span>
                        <a href="{{ route('admin.pricing-zones.edit', $zone) }}" wire:navigate class="hover:text-brand">{{ $zone->name }}</a>
                    </span>
                    @if ($zone->note)
                        <p class="text-xs text-muted">{{ $zone->note }}</p>
                    @endif
                </td>
                <td class="px-4 py-3">{{ $zone->level }}</td>
                <td class="px-4 py-3">{{ $zone->geojson ? 'Çəkilib' : 'Çəkilməyib' }}</td>
                <td class="px-4 py-3">{{ $zone->active_tariffs_count }} / {{ count(\App\Modules\Website\Enums\Vehicle::cases()) }}</td>
                <td class="px-4 py-3"><x-admin.status-badge :active="$zone->status" /></td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        <x-admin.button variant="ghost" size="sm" :href="route('admin.pricing-zones.edit', $zone)" wire:navigate aria-label="Xəritə və tariflər"><x-admin.icon name="map-pin" class="size-4" /></x-admin.button>
                        @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $zone->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-admin.table>

    <x-admin.modal wire:model="showForm" title="Yeni qiymət zonası">
        <form wire:submit="store" class="grid gap-4">
            <x-admin.field label="Ad" for="pz-name" error="name" required>
                <x-admin.input id="pz-name" wire:model="name" placeholder="Bakı mərkəz" :invalid="$errors->has('name')" />
            </x-admin.field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field label="Səviyyə (böyük olan üstündür)" for="pz-level" error="level" required>
                    <x-admin.input id="pz-level" type="number" min="1" step="1" wire:model="level" :invalid="$errors->has('level')" />
                </x-admin.field>
                <x-admin.field label="Rəng" for="pz-color" error="color" required>
                    <input id="pz-color" type="color" wire:model="color" class="h-[42px] w-full cursor-pointer rounded-xl border border-line bg-white px-1">
                </x-admin.field>
            </div>
            <p class="text-xs text-muted">Yadda saxladıqdan sonra zonanı xəritədə çəkib nəqliyyat tariflərini daxil edəcəksiniz.</p>
            <div class="flex justify-end gap-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="store">Davam et</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.confirm-delete />
</div>
