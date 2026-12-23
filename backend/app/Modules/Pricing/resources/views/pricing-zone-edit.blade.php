@assets
    @include('pricing::partials.zone-map-assets')
@endassets

@php($canEdit = $this->can('update'))
<form wire:submit="save" class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="text-sm text-muted" aria-label="Breadcrumb">
            <a href="{{ route('admin.pricing-zones.index') }}" wire:navigate class="hover:text-ink">Qiymət zonaları</a>
            <span class="mx-1.5">/</span>
            <span class="font-medium text-ink">{{ $zone->name }}</span>
        </nav>
        @if ($canEdit)<x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button>@endif
    </div>

    @if ($errors->any())
        <p role="alert" class="rounded-[10px] border border-brand/30 bg-brand-surface px-3 py-2.5 text-sm font-medium text-brand">
            Yadda saxlanılmadı: {{ $errors->first() }}
            @if ($errors->count() > 1) ({{ $errors->count() }} xəta, qırmızı ilə işarələnib) @endif
        </p>
    @endif

    <section class="grid gap-4 rounded-2xl border border-line bg-white p-5 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.field label="Ad" for="pz-name" error="name" required>
            <x-admin.input id="pz-name" wire:model="name" :disabled="! $canEdit" :invalid="$errors->has('name')" />
        </x-admin.field>
        <x-admin.field label="Səviyyə (böyük olan üstündür)" for="pz-level" error="level" required>
            <x-admin.input id="pz-level" type="number" min="1" step="1" wire:model="level" :disabled="! $canEdit" :invalid="$errors->has('level')" />
        </x-admin.field>
        <x-admin.field label="Rəng" for="pz-color" error="color" required>
            <input id="pz-color" type="color" wire:model="color" @disabled(! $canEdit) class="h-[42px] w-full cursor-pointer rounded-xl border border-line bg-white px-1">
        </x-admin.field>
        <label class="flex items-center gap-2 self-end pb-3 text-sm">
            <input type="checkbox" wire:model="status" @disabled(! $canEdit) class="size-4 accent-brand"> Aktiv (kalkulyatorda istifadə olunur)
        </label>
        <x-admin.field label="Qeyd" for="pz-note" error="note" class="sm:col-span-2 lg:col-span-4">
            <x-admin.textarea id="pz-note" wire:model="note" rows="2" :disabled="! $canEdit" />
        </x-admin.field>
    </section>

    <section class="overflow-hidden rounded-2xl border border-line bg-white">
        <header class="border-b border-line bg-surface/60 px-4 py-3">
            <h2 class="font-semibold">Xəritədə sahə</h2>
            <p class="text-xs text-muted">
                @if ($canEdit)
                    «Nöqtələrlə çək» düyməsini basın, xəritəyə nöqtələr qoyun və onları birləşdirin. Soldakı alətlərlə də poliqon və ya düzbucaqlı çəkmək, nöqtələri sürüşdürmək, «kəs» aləti ilə hissə çıxarmaq olar. Bir zona bir neçə sahədən ibarət ola bilər. Qırıq xətlər digər zonalardır. Dəyişiklik «Yadda saxla» ilə qeyd olunur.
                @else
                    Zonanın sahəsi. Qırıq xətlər digər zonalardır.
                @endif
            </p>
        </header>
        @error('area')<p class="border-b border-line px-4 py-2.5 text-sm font-medium text-brand">{{ $message }}</p>@enderror
        {{-- Not re-rendered by Livewire: the map keeps its state; after saving it reloads the stored shape. --}}
        <div wire:ignore
             x-data="kuryerZoneMap({ area: @js($area), others: @js($others), color: @js($color), editable: @js($canEdit) })"
             x-on:zone-area-saved.window="load($event.detail.area)">
            @if ($canEdit)
                <div class="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3 text-sm">
                    <x-admin.button size="sm" x-show="! pinning" @click="startPins()"><x-admin.icon name="plus" class="size-4" /> Nöqtələrlə çək</x-admin.button>
                    <x-admin.button size="sm" x-show="pinning" x-cloak x-bind:disabled="pinCount < 3" @click="connectPins()">Hamısını birləşdir</x-admin.button>
                    <x-admin.button variant="secondary" size="sm" x-show="pinning" x-cloak x-bind:disabled="! pinCount" @click="undoPin()">Son nöqtəni sil</x-admin.button>
                    <x-admin.button variant="ghost" size="sm" x-show="pinning" x-cloak @click="stopPins()">Ləğv et</x-admin.button>
                    <p x-show="pinning" x-cloak class="text-xs text-muted" aria-live="polite">
                        <span x-show="pinCount < 3">Xəritəyə klikləyib ən azı 3 nöqtə qoyun. Nöqtəni sürüşdürüb yerini dəyişə bilərsiniz.</span>
                        <span x-show="pinCount >= 3 && linkedCount < 3">Nöqtələri növbə ilə klikləyib birləşdirin və ya «Hamısını birləşdir» basın.</span>
                        <span x-show="linkedCount >= 3">Sahəni bağlamaq üçün birinci birləşdirdiyiniz nöqtəyə yenidən klikləyin.</span>
                    </p>
                    <p x-show="pinError" x-cloak x-text="pinError" role="alert" class="w-full text-xs font-medium text-brand"></p>
                </div>
            @endif
            <div x-ref="map" class="relative z-0 h-[560px] w-full" role="application" aria-label="Zonanın xəritəsi"></div>
            @if ($canEdit)
                <div class="flex flex-col gap-3 border-t border-line px-4 py-3 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-admin.button variant="secondary" size="sm" type="button" @click="clearAll()">Sahəni təmizlə</x-admin.button>
                    </div>
                    <details>
                        <summary class="cursor-pointer font-medium">GeoJSON idxal et (məs. OpenStreetMap-dan rayon sərhədi)</summary>
                        <div class="mt-3 grid gap-2">
                            <x-admin.textarea x-model="importText" rows="4" placeholder='{"type":"FeatureCollection","features":[...]}' />
                            <p x-show="importError" x-text="importError" class="text-xs text-brand"></p>
                            <div><x-admin.button variant="secondary" size="sm" type="button" @click="importGeoJson()">Xəritəyə əlavə et</x-admin.button></div>
                        </div>
                    </details>
                </div>
            @endif
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-line bg-white">
        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface/60 px-4 py-3">
            <div>
                <h2 class="font-semibold">Nəqliyyat növləri üzrə tariflər</h2>
                <p class="text-xs text-muted">Qiymət = başlanğıc tarif + (məsafə − daxil olan km) × hər km + əlavə ünvan, gözləmə və çəki. Söndürülmüş nəqliyyat bu zonada təklif olunmur. Boş buraxılan əlavə xanalar (daxil olan km, əlavə ünvan, gözləmə, əlavə kq, pulsuz kq) 0 sayılır.</p>
            </div>
            @if ($canEdit)
                <x-admin.button variant="secondary" size="sm" type="button" wire:click="copyDefaults">Ümumi tariflərdən köçür</x-admin.button>
            @endif
        </header>
        @error('rows')<p class="border-b border-line px-4 py-2.5 text-sm font-medium text-brand">{{ $message }}</p>@enderror
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">
                <thead class="text-xs font-semibold uppercase text-muted">
                    <tr>
                        <th class="w-44 px-4 py-2">Nəqliyyat</th>
                        <th class="px-2 py-2">Başlanğıc, ₼</th>
                        <th class="px-2 py-2">Daxil olan km</th>
                        <th class="px-2 py-2">Hər km, ₼</th>
                        <th class="px-2 py-2">Əlavə ünvan, ₼</th>
                        <th class="px-2 py-2">Gözləmə, ₼/dəq</th>
                        <th class="px-2 py-2">Əlavə kq, ₼</th>
                        <th class="px-2 py-2">Pulsuz kq</th>
                        <th class="px-2 py-2">Maks. kq</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($vehicles as $vehicle)
                        @php($base = "rows.{$vehicle->value}")
                        <tr wire:key="{{ $base }}" x-data="{ on: $wire.entangle('{{ $base }}.enabled') }" :class="on ? '' : 'bg-surface/50 text-muted'">
                            <td class="px-4 py-2">
                                <label class="flex items-center gap-2 font-medium">
                                    <input type="checkbox" wire:model="{{ $base }}.enabled" @disabled(! $canEdit) class="size-4 accent-brand">
                                    {{ $vehicle->label() }}
                                </label>
                            </td>
                            @foreach (\App\Modules\Pricing\Livewire\PricingZoneEdit::FIELDS as $field)
                                <td class="px-2 py-2">
                                    <x-admin.input wire:model="{{ $base }}.{{ $field }}" class="min-w-24" type="number" step="0.01" min="0" inputmode="decimal"
                                                   x-bind:disabled="! on || {{ $canEdit ? 'false' : 'true' }}"
                                                   aria-label="{{ $vehicle->label() }}: {{ $field }}" :invalid="$errors->has($base.'.'.$field)" />
                                    @error($base.'.'.$field)<p class="mt-1 text-xs text-brand">{{ $message }}</p>@enderror
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($canEdit)
        <div class="flex justify-end"><x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button></div>
    @endif
</form>
