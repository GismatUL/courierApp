<div class="flex flex-col gap-5">
    <x-admin.page-header description="İstifadə şərtləri, məxfilik siyasəti və razılıq mətni. Mətndə {company}, {tax_id}, {email}, {phone}, {address} yazsanız, Sayt › Əlaqə və linklər səhifəsindəki dəyərlərlə əvəz olunur. Abzasları boş sətirlə ayırın." />

    <x-admin.table :empty="$pages->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Səhifə</th>
            <th class="px-4 py-3">URL</th>
            <th class="px-4 py-3">Bölmələr</th>
            <th class="px-4 py-3">Yenilənib</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($pages as $page)
            <tr wire:key="legal-{{ $page->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3">
                    <p class="font-semibold">{{ $page->title }}</p>
                    <p class="text-xs text-muted">{{ $page->lead }}</p>
                </td>
                <td class="px-4 py-3 font-mono text-xs text-muted">/{{ $page->slug }}</td>
                <td class="px-4 py-3 text-muted">{{ count($page->sections ?? []) }}</td>
                <td class="px-4 py-3 text-muted">{{ $page->revised_on->format('d.m.Y') }}</td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $page->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-admin.table>

    <x-admin.modal wire:model="showForm" title="Səhifəni redaktə et" max-width="max-w-4xl">
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-[1fr_200px]">
            <x-admin.field label="Başlıq" for="legal-title" error="form.title" required>
                <x-admin.input id="legal-title" wire:model="form.title" :invalid="$errors->has('form.title')" />
            </x-admin.field>
            <x-admin.field label="Yenilənmə tarixi" for="legal-date" error="form.revised_on" required>
                <x-admin.input id="legal-date" type="date" wire:model="form.revised_on" :invalid="$errors->has('form.revised_on')" />
            </x-admin.field>
            <x-admin.field label="Giriş" for="legal-lead" error="form.lead" required class="sm:col-span-2">
                <x-admin.input id="legal-lead" wire:model="form.lead" :invalid="$errors->has('form.lead')" />
            </x-admin.field>

            <div class="flex flex-col gap-4 sm:col-span-2">
                @error('form.sections')<p class="text-sm text-brand">{{ $message }}</p>@enderror
                @foreach ($form->sections as $i => $section)
                    <fieldset wire:key="section-{{ $i }}" class="grid gap-3 rounded-xl border border-line p-4 sm:grid-cols-[1fr_180px_auto]">
                        <legend class="px-1 text-xs font-semibold text-muted">Bölmə {{ $i + 1 }}</legend>
                        <x-admin.field label="Başlıq" for="sec-title-{{ $i }}" error="form.sections.{{ $i }}.title" required>
                            <x-admin.input id="sec-title-{{ $i }}" wire:model="form.sections.{{ $i }}.title" :invalid="$errors->has('form.sections.'.$i.'.title')" />
                        </x-admin.field>
                        <x-admin.field label="Lövbər (#)" for="sec-anchor-{{ $i }}" error="form.sections.{{ $i }}.anchor" required>
                            <x-admin.input id="sec-anchor-{{ $i }}" wire:model="form.sections.{{ $i }}.anchor" :invalid="$errors->has('form.sections.'.$i.'.anchor')" />
                        </x-admin.field>
                        <div class="flex items-end">
                            <x-admin.button variant="ghost" size="sm" wire:click="removeSection({{ $i }})" aria-label="Bölməni sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>
                        </div>
                        <x-admin.field label="Mətn" for="sec-body-{{ $i }}" error="form.sections.{{ $i }}.body" required class="sm:col-span-3">
                            <x-admin.textarea id="sec-body-{{ $i }}" rows="5" wire:model="form.sections.{{ $i }}.body" :invalid="$errors->has('form.sections.'.$i.'.body')" />
                        </x-admin.field>
                    </fieldset>
                @endforeach
                <x-admin.button variant="secondary" wire:click="addSection" class="self-start"><x-admin.icon name="plus" class="size-4" /> Bölmə əlavə et</x-admin.button>
            </div>

            <div class="flex justify-end gap-2 sm:col-span-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button>
            </div>
        </form>
    </x-admin.modal>
</div>
