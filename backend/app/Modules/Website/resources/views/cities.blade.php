<div class="flex flex-col gap-5">
    <x-admin.page-header description="Saytdakı şəhər seçimi və kuryer qeydiyyatı bu siyahıdan gəlir. Populyar şəhərlər seçimdə ilk göstərilir.">
        @if ($this->can('create'))<x-admin.button wire:click="create"><x-admin.icon name="plus" class="size-4" /> Əlavə et</x-admin.button>@endif
    </x-admin.page-header>

    <x-admin.filters>
        <x-admin.field label="Region" for="f-region" class="w-full sm:w-48">
            <x-admin.select id="f-region" wire:model.live="region" placeholder="Hamısı">
                @foreach ($regions as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Ad" for="f-search" class="w-full sm:w-48">
            <x-admin.input id="f-search" wire:model.live.debounce.300ms="search" placeholder="Axtar…" />
        </x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$cities->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Sıra</th>
            <th class="px-4 py-3">Ad</th>
            <th class="px-4 py-3">Region</th>
            <th class="px-4 py-3">Populyar</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($cities as $city)
            <tr wire:key="city-{{ $city->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 text-muted">{{ $city->position }}</td>
                <td class="px-4 py-3 font-semibold">{{ $city->name }}</td>
                <td class="px-4 py-3">{{ $city->region }}</td>
                <td class="px-4 py-3">{{ $city->is_popular ? 'Bəli' : '—' }}</td>
                <td class="px-4 py-3"><x-admin.status-badge :active="$city->status" /></td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $city->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                        @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $city->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-admin.table>

    <x-admin.modal wire:model="showForm" :title="$form->id ? 'Şəhəri redaktə et' : 'Yeni şəhər'">
        <form wire:submit="save" class="grid gap-4">
            <x-admin.field label="Ad" for="city-name" error="form.name" required>
                <x-admin.input id="city-name" wire:model="form.name" :invalid="$errors->has('form.name')" />
            </x-admin.field>
            <x-admin.field label="Region" for="city-region" error="form.region" required>
                <x-admin.input id="city-region" wire:model="form.region" list="city-regions" :invalid="$errors->has('form.region')" />
                <datalist id="city-regions">@foreach ($regions as $r)<option value="{{ $r }}"></option>@endforeach</datalist>
            </x-admin.field>
            <x-admin.field label="Sıra" for="city-position" error="form.position" required>
                <x-admin.input id="city-position" type="number" min="0" wire:model="form.position" :invalid="$errors->has('form.position')" />
            </x-admin.field>
            <p class="text-xs text-muted">Şəhər səhifəsi (/cities/…). Boş sahələrdə regionun standart mətni göstərilir.</p>
            <x-admin.field label="Çatdırılma müddəti" for="city-time" error="form.delivery_time">
                <x-admin.input id="city-time" wire:model="form.delivery_time" placeholder="məs. 1–2 saat" :invalid="$errors->has('form.delivery_time')" />
            </x-admin.field>
            <x-admin.field label="Müddət haqqında qeyd" for="city-note" error="form.delivery_note">
                <x-admin.textarea id="city-note" rows="2" wire:model="form.delivery_note" :invalid="$errors->has('form.delivery_note')" />
            </x-admin.field>
            <x-admin.field label="Nəqliyyat" for="city-vehicles" error="form.vehicles_note">
                <x-admin.input id="city-vehicles" wire:model="form.vehicles_note" placeholder="məs. Moto, avtomobil və yük maşını" :invalid="$errors->has('form.vehicles_note')" />
            </x-admin.field>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="form.is_popular" class="size-4 accent-brand"> Populyar (seçimdə ilk göstərilir)
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="form.status" class="size-4 accent-brand"> Aktiv
            </label>
            <div class="flex justify-end gap-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.confirm-delete />
</div>
