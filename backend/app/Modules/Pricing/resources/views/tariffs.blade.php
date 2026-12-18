@php($money = fn ($v) => number_format((float) $v, 2, ',', ' ').' ₼')
<div class="flex flex-col gap-5">
    <x-admin.page-header description="Saytdakı qiymət hesablayıcısı, sifariş forması və «Tariflər» səhifəsi bu qiymətlərdən istifadə edir. Dəyişiklik dərhal qüvvəyə minir.">
        @can('website_guide_read')<x-admin.button variant="ghost" :href="route('admin.website.guide').'#tarifler'"><x-admin.icon name="book-open" class="size-4" /> Təlimat</x-admin.button>@endcan
    </x-admin.page-header>

    <x-admin.table>
        <x-slot:head>
            <th class="px-4 py-3">Nəqliyyat</th>
            <th class="px-4 py-3">Başlanğıc</th>
            <th class="px-4 py-3">Hər km</th>
            <th class="px-4 py-3">Hər əlavə ünvan</th>
            <th class="px-4 py-3">Gözləmə / dəq</th>
            <th class="px-4 py-3">Hər əlavə kq</th>
            <th class="px-4 py-3">Pulsuz / maks. çəki</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($tariffs as $t)
            <tr wire:key="tariff-{{ $t->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 font-semibold">{{ $t->vehicle->label() }}</td>
                <td class="px-4 py-3">{{ $money($t->base) }}</td>
                <td class="px-4 py-3">{{ $money($t->per_km) }}</td>
                <td class="px-4 py-3">{{ $money($t->per_stop) }}</td>
                <td class="px-4 py-3">{{ $money($t->per_wait_min) }}</td>
                <td class="px-4 py-3">{{ $money($t->per_kg) }}</td>
                <td class="whitespace-nowrap px-4 py-3">{{ (float) $t->free_kg }} / {{ (float) $t->max_kg }} kq</td>
                <td class="px-4 py-3"><x-admin.status-badge :active="$t->status" /></td>
                <td class="px-4 py-3 text-right">
                    @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="editTariff({{ $t->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                </td>
            </tr>
        @endforeach
    </x-admin.table>

    <div class="grid gap-5 lg:grid-cols-2 lg:items-start">
        <section class="flex flex-col gap-3">
            <h2 class="text-base font-semibold">Əlavə xidmətlər</h2>
            <x-admin.table>
                <x-slot:head>
                    <th class="px-4 py-3">Xidmət</th>
                    <th class="px-4 py-3">Qiymət</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
                </x-slot:head>
                @foreach ($extras as $x)
                    <tr wire:key="extra-{{ $x->id }}" class="hover:bg-surface/50">
                        <td class="px-4 py-3 font-semibold">{{ $x->label }}</td>
                        <td class="px-4 py-3">{{ (float) $x->price > 0 ? $money($x->price) : 'Pulsuz' }}</td>
                        <td class="px-4 py-3"><x-admin.status-badge :active="$x->status" /></td>
                        <td class="px-4 py-3 text-right">
                            @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="editExtra({{ $x->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
        </section>

        <section class="flex flex-col gap-3">
            <h2 class="text-base font-semibold">Sifariş qaydaları</h2>
            <form wire:submit="saveRules" class="grid gap-4 rounded-2xl border border-line bg-white p-5">
                @foreach ($ruleLabels as $key => $label)
                    <x-admin.field :label="$label" :for="'rule-'.$key" :error="'settings.'.$key" required>
                        <x-admin.input :id="'rule-'.$key" type="number" step="0.01" min="0" wire:model="settings.{{ $key }}" :disabled="! $this->can('update')" :invalid="$errors->has('settings.'.$key)" />
                    </x-admin.field>
                @endforeach
                @if ($this->can('update'))
                    <div class="flex justify-end"><x-admin.button type="submit" wire:loading.attr="disabled" wire:target="saveRules">Yadda saxla</x-admin.button></div>
                @endif
            </form>
        </section>
    </div>

    <x-admin.modal wire:model="showTariff" title="Tarifi redaktə et">
        <form wire:submit="saveTariff" class="grid gap-4 sm:grid-cols-2">
            @foreach (['base' => 'Başlanğıc tarif, ₼', 'per_km' => 'Hər km, ₼', 'per_stop' => 'Hər əlavə ünvan, ₼', 'per_wait_min' => 'Gözləmə, ₼/dəq', 'per_kg' => 'Hər əlavə kq, ₼', 'free_kg' => 'Pulsuz çəki, kq', 'max_kg' => 'Maksimum çəki, kq'] as $field => $label)
                <x-admin.field :label="$label" :for="'tariff-'.$field" :error="'tariff.'.$field" required>
                    <x-admin.input :id="'tariff-'.$field" type="number" step="0.01" min="0" wire:model="tariff.{{ $field }}" :invalid="$errors->has('tariff.'.$field)" />
                </x-admin.field>
            @endforeach
            <label class="flex items-center gap-2 self-end pb-3 text-sm">
                <input type="checkbox" wire:model="tariff.status" class="size-4 accent-brand"> Aktiv (saytda göstərilir)
            </label>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="saveTariff">Yadda saxla</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.modal wire:model="showExtra" title="Xidməti redaktə et">
        <form wire:submit="saveExtra" class="grid gap-4">
            <x-admin.field label="Ad" for="extra-label" error="extra.label" required>
                <x-admin.input id="extra-label" wire:model="extra.label" :invalid="$errors->has('extra.label')" />
            </x-admin.field>
            <x-admin.field label="Qiymət, ₼ (0 = pulsuz)" for="extra-price" error="extra.price" required>
                <x-admin.input id="extra-price" type="number" step="0.01" min="0" wire:model="extra.price" :invalid="$errors->has('extra.price')" />
            </x-admin.field>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="extra.status" class="size-4 accent-brand"> Aktiv
            </label>
            <div class="flex justify-end gap-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="saveExtra">Yadda saxla</x-admin.button>
            </div>
        </form>
    </x-admin.modal>
</div>
