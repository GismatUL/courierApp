@php($baku = fn ($t) => $t?->timezone('Asia/Baku')->format('d.m.Y H:i'))
<div class="flex flex-col gap-5">
    <x-admin.page-header description="Sifariş formasında daxil edilən kodlar. Endirim planlı çatdırılma endirimindən sonra tətbiq olunur. İstifadə olunmuş kod silinmir, passiv edilir.">
        @can('website_guide_read')<x-admin.button variant="ghost" :href="route('admin.website.guide').'#promokodlar'"><x-admin.icon name="book-open" class="size-4" /> Təlimat</x-admin.button>@endcan
        @if ($this->can('create'))<x-admin.button wire:click="create"><x-admin.icon name="plus" class="size-4" /> Əlavə et</x-admin.button>@endif
    </x-admin.page-header>

    <x-admin.filters>
        <x-admin.field label="Kod" for="f-search" class="w-full sm:w-56">
            <x-admin.input id="f-search" wire:model.live.debounce.300ms="search" placeholder="Axtar…" />
        </x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$promos->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Kod</th>
            <th class="px-4 py-3">Endirim</th>
            <th class="px-4 py-3">Min. sifariş</th>
            <th class="px-4 py-3">İstifadə</th>
            <th class="px-4 py-3">Müddət</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($promos as $promo)
            <tr wire:key="promo-{{ $promo->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 font-mono font-semibold">{{ $promo->code }}</td>
                <td class="px-4 py-3">{{ $promo->type->value === 'percent' ? (float) $promo->value.'%' : number_format((float) $promo->value, 2, ',', ' ').' ₼' }}</td>
                <td class="px-4 py-3">{{ (float) $promo->min_subtotal > 0 ? number_format((float) $promo->min_subtotal, 2, ',', ' ').' ₼' : '—' }}</td>
                <td class="whitespace-nowrap px-4 py-3">
                    {{ $promo->used_count }}{{ $promo->max_uses ? ' / '.$promo->max_uses : '' }}
                    @if ($promo->max_uses_per_client)<p class="text-xs text-muted">müştəri başına {{ $promo->max_uses_per_client }}</p>@endif
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $baku($promo->starts_at) ?? '…' }} — {{ $baku($promo->ends_at) ?? '…' }}</td>
                <td class="px-4 py-3"><x-admin.status-badge :active="$promo->status" /></td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $promo->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                        @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $promo->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:footer>{{ $promos->links() }}</x-slot:footer>
    </x-admin.table>

    <x-admin.modal wire:model="showForm" :title="$form->id ? 'Promokodu redaktə et' : 'Yeni promokod'">
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            <x-admin.field label="Kod" for="promo-code" error="form.code" required>
                <x-admin.input id="promo-code" wire:model="form.code" class="font-mono uppercase" :invalid="$errors->has('form.code')" />
            </x-admin.field>
            <x-admin.field label="Növ" for="promo-type" error="form.type" required>
                <x-admin.select id="promo-type" wire:model.live="form.type" :invalid="$errors->has('form.type')">
                    @foreach ($types as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            <x-admin.field :label="$form->type === 'percent' ? 'Endirim, %' : 'Endirim, ₼'" for="promo-value" error="form.value" required>
                <x-admin.input id="promo-value" type="number" step="0.01" min="0" wire:model="form.value" :invalid="$errors->has('form.value')" />
            </x-admin.field>
            <x-admin.field label="Minimum sifariş, ₼" for="promo-min" error="form.min_subtotal" required>
                <x-admin.input id="promo-min" type="number" step="0.01" min="0" wire:model="form.min_subtotal" :invalid="$errors->has('form.min_subtotal')" />
            </x-admin.field>
            <x-admin.field label="Ümumi limit (boş = limitsiz)" for="promo-max" error="form.max_uses">
                <x-admin.input id="promo-max" type="number" min="1" wire:model="form.max_uses" :invalid="$errors->has('form.max_uses')" />
            </x-admin.field>
            <x-admin.field label="Müştəri başına limit" for="promo-max-client" error="form.max_uses_per_client">
                <x-admin.input id="promo-max-client" type="number" min="1" wire:model="form.max_uses_per_client" :invalid="$errors->has('form.max_uses_per_client')" />
            </x-admin.field>
            <x-admin.field label="Başlama (Bakı vaxtı)" for="promo-start" error="form.starts_at">
                <x-admin.input id="promo-start" type="datetime-local" wire:model="form.starts_at" :invalid="$errors->has('form.starts_at')" />
            </x-admin.field>
            <x-admin.field label="Bitmə (Bakı vaxtı)" for="promo-end" error="form.ends_at">
                <x-admin.input id="promo-end" type="datetime-local" wire:model="form.ends_at" :invalid="$errors->has('form.ends_at')" />
            </x-admin.field>
            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input type="checkbox" wire:model="form.status" class="size-4 accent-brand"> Aktiv
            </label>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.confirm-delete />
</div>
