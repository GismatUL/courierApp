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
                    Zonanın sərhədini çəkin və ya düzəldin. Bir zona bir neçə sahədən ibarət ola bilər. Qırıq xətlər digər zonalardır. Dəyişiklik «Yadda saxla» ilə qeyd olunur.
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
                @php($tools = [
                    'pins' => ['map-pin', 'Nöqtələrlə çək'],
                    'rect' => ['square', 'Düzbucaqlı'],
                    'edit' => ['pencil', 'Redaktə'],
                    'move' => ['move', 'Yerini dəyiş'],
                    'cut' => ['scissors', 'Kəs'],
                    'remove' => ['trash-2', 'Sahəni sil'],
                ])
                <div class="flex flex-col gap-2.5 border-b border-line px-4 py-3 text-sm">
                    <div class="flex flex-wrap items-center gap-2" role="toolbar" aria-label="Xəritə alətləri">
                        @foreach ($tools as $mode => [$icon, $label])
                            <button type="button" @click="setMode('{{ $mode }}')"
                                    @if (! in_array($mode, ['pins', 'rect'])) x-bind:disabled="! areaCount" @endif
                                    x-bind:aria-pressed="mode === '{{ $mode }}'"
                                    x-bind:class="mode === '{{ $mode }}' ? 'border-brand bg-brand text-white' : 'border-line bg-white text-ink hover:bg-surface'"
                                    class="inline-flex items-center gap-1.5 rounded-xl border px-2.5 py-1.5 text-xs font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand">
                                <x-admin.icon :name="$icon" class="size-4" /> {{ $label }}
                            </button>
                        @endforeach
                        <span class="mx-1 h-5 w-px bg-line" aria-hidden="true"></span>
                        <x-admin.button variant="ghost" size="sm" title="Geri al (Ctrl+Z)" x-bind:disabled="! canUndo" @click="undo()"><x-admin.icon name="undo-2" class="size-4" /> Geri al</x-admin.button>
                        <x-admin.button variant="ghost" size="sm" title="Təkrarla (Ctrl+Y)" x-bind:disabled="! canRedo" @click="redo()"><x-admin.icon name="redo-2" class="size-4" /> Təkrarla</x-admin.button>
                        <span x-show="dirty" x-cloak class="ml-auto text-xs font-medium text-brand">Yadda saxlanılmayıb</span>
                    </div>
                    <div class="flex min-h-8 flex-wrap items-center gap-2">
                        <x-admin.button size="sm" x-show="mode === 'pins' && pinCount >= 3" x-cloak @click="connectPins()">Hamısını birləşdir</x-admin.button>
                        <p class="text-xs text-muted" aria-live="polite">
                            <span x-show="mode === 'pins' && pinCount < 3" x-cloak>Xəritəyə klikləyib ən azı 3 nöqtə qoyun. Nöqtəni sürüşdürmək, «×» ilə silmək olar.</span>
                            <span x-show="mode === 'pins' && pinCount >= 3 && linkedCount < 3" x-cloak>Nöqtələri növbə ilə klikləyib birləşdirin və ya hamısını birdən birləşdirin.</span>
                            <span x-show="mode === 'pins' && linkedCount >= 3" x-cloak>Sahəni bağlamaq üçün birinci birləşdirdiyiniz nöqtəyə yenidən klikləyin.</span>
                            <span x-show="mode === 'rect'" x-cloak>İki əks künc göstərin.</span>
                            <span x-show="mode === 'edit'" x-cloak>Nöqtəni sürüşdürün. Silmək üçün üstünə klikləyin. Yeni nöqtə üçün xəttin ortasındakı işarəni çəkin.</span>
                            <span x-show="mode === 'move'" x-cloak>Sahəni bütövlükdə sürüşdürün.</span>
                            <span x-show="mode === 'cut'" x-cloak>Çıxarılacaq hissənin sərhədini nöqtə-nöqtə çəkin və birinci nöqtəyə qayıdın.</span>
                            <span x-show="mode === 'remove'" x-cloak>Silmək istədiyiniz sahəyə klikləyin.</span>
                        </p>
                    </div>
                    <p x-show="pinError" x-cloak x-text="pinError" role="alert" class="text-xs font-medium text-brand"></p>
                </div>
            @endif
            <div x-ref="map" class="relative z-0 h-[560px] w-full" role="application" aria-label="Zonanın xəritəsi"></div>
            @if ($canEdit)
                <div class="flex flex-col gap-3 border-t border-line px-4 py-3 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-admin.button variant="secondary" size="sm" type="button" x-bind:disabled="! areaCount && ! pinCount" @click="clearAll()">Hamısını təmizlə</x-admin.button>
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
