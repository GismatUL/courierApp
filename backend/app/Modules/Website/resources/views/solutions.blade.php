<div class="flex flex-col gap-5">
    <x-admin.page-header description="Saytın sənaye səhifələri (/solutions). Ana səhifədəki kateqoriya kartları da bu səhifələrə aparır.">
        @if ($this->can('create'))<x-admin.button wire:click="create"><x-admin.icon name="plus" class="size-4" /> Əlavə et</x-admin.button>@endif
    </x-admin.page-header>

    <x-admin.table :empty="$solutions->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Sıra</th>
            <th class="px-4 py-3">Başlıq</th>
            <th class="px-4 py-3">URL</th>
            <th class="px-4 py-3">Kimin üçün</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($solutions as $solution)
            <tr wire:key="solution-{{ $solution->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 text-muted">{{ $solution->position }}</td>
                <td class="px-4 py-3">
                    <p class="font-semibold">{{ $solution->title }}</p>
                    <p class="text-xs text-muted">{{ $solution->short }}</p>
                </td>
                <td class="px-4 py-3 font-mono text-xs text-muted">/solutions/{{ $solution->slug }}</td>
                <td class="px-4 py-3 text-muted">{{ $solution->for_business ? 'Biznes' : 'Fərdi' }}</td>
                <td class="px-4 py-3"><x-admin.status-badge :active="$solution->status" /></td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $solution->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                        @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $solution->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-admin.table>

    <x-admin.modal wire:model="showForm" :title="$form->id ? 'Həlli redaktə et' : 'Yeni həll'" max-width="max-w-3xl">
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            <x-admin.field label="Başlıq" for="sol-title" error="form.title" required>
                <x-admin.input id="sol-title" wire:model="form.title" :invalid="$errors->has('form.title')" />
            </x-admin.field>
            <x-admin.field label="URL (slug)" for="sol-slug" error="form.slug" required>
                <x-admin.input id="sol-slug" wire:model="form.slug" placeholder="onlayn-magazalar" :invalid="$errors->has('form.slug')" />
            </x-admin.field>
            <x-admin.field label="Qısa təsvir (kartda)" for="sol-short" error="form.short" required>
                <x-admin.input id="sol-short" wire:model="form.short" :invalid="$errors->has('form.short')" />
            </x-admin.field>
            <x-admin.field label="İkon" for="sol-icon" error="form.icon" required>
                <x-admin.select id="sol-icon" wire:model="form.icon" :invalid="$errors->has('form.icon')">
                    @foreach ($icons as $icon)<option value="{{ $icon }}">{{ $icon }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            <x-admin.field label="Giriş mətni" for="sol-lead" error="form.lead" required class="sm:col-span-2">
                <x-admin.textarea id="sol-lead" rows="2" wire:model="form.lead" :invalid="$errors->has('form.lead')" />
            </x-admin.field>
            <x-admin.field label="Üstünlüklər — hər sətirdə «Başlıq | mətn»" for="sol-points" error="form.points" required class="sm:col-span-2">
                <x-admin.textarea id="sol-points" rows="5" wire:model="form.points" :invalid="$errors->has('form.points')" />
            </x-admin.field>
            <x-admin.field label="Tövsiyə olunan nəqliyyat" for="sol-vehicle" error="form.vehicle" required>
                <x-admin.input id="sol-vehicle" wire:model="form.vehicle" :invalid="$errors->has('form.vehicle')" />
            </x-admin.field>
            <x-admin.field label="Sıra" for="sol-position" error="form.position" required>
                <x-admin.input id="sol-position" type="number" min="0" wire:model="form.position" :invalid="$errors->has('form.position')" />
            </x-admin.field>
            <x-admin.field label="Əlavə xidmətlər — hər sətirdə bir" for="sol-extras" error="form.extras" class="sm:col-span-2">
                <x-admin.textarea id="sol-extras" rows="3" wire:model="form.extras" :invalid="$errors->has('form.extras')" />
            </x-admin.field>
            <div class="flex flex-wrap gap-6 text-sm sm:col-span-2">
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="form.for_business" class="size-4 accent-brand"> Biznes üçün (biznes müraciət forması göstərilir)</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="form.status" class="size-4 accent-brand"> Aktiv</label>
            </div>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.confirm-delete />
</div>
