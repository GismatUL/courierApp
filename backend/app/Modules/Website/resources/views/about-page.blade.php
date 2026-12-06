<div class="flex flex-col gap-5">
    <x-admin.page-header description="Saytın «Haqqımızda» səhifəsi (/about). Blokları istədiyiniz sıra ilə düzün: mətn, şəkil və ya YouTube video. Abzasları boş sətirlə ayırın.">
        @if ($this->can('create'))
            <x-admin.button variant="secondary" wire:click="create('text')"><x-admin.icon name="plus" class="size-4" /> Mətn</x-admin.button>
            <x-admin.button variant="secondary" wire:click="create('image')"><x-admin.icon name="plus" class="size-4" /> Şəkil</x-admin.button>
            <x-admin.button wire:click="create('video')"><x-admin.icon name="plus" class="size-4" /> YouTube video</x-admin.button>
        @endif
    </x-admin.page-header>

    <form wire:submit="saveHeading" class="grid gap-4 rounded-2xl border border-line bg-white p-5 sm:grid-cols-[1fr_2fr_auto] sm:items-end">
        <x-admin.field label="Səhifə başlığı" for="about-title" error="pageTitle" required>
            <x-admin.input id="about-title" wire:model="pageTitle" :disabled="! $this->can('update')" :invalid="$errors->has('pageTitle')" />
        </x-admin.field>
        <x-admin.field label="Giriş mətni" for="about-lead" error="pageLead">
            <x-admin.input id="about-lead" wire:model="pageLead" :disabled="! $this->can('update')" :invalid="$errors->has('pageLead')" />
        </x-admin.field>
        @if ($this->can('update'))<x-admin.button type="submit" wire:loading.attr="disabled" wire:target="saveHeading">Yadda saxla</x-admin.button>@endif
    </form>

    <x-admin.table :empty="$blocks->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Sıra</th>
            <th class="px-4 py-3">Növ</th>
            <th class="px-4 py-3">Önizləmə</th>
            <th class="px-4 py-3">Başlıq / mətn</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($blocks as $block)
            <tr wire:key="about-{{ $block->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3">
                    @if ($this->can('update'))
                        <div class="flex flex-col">
                            <button type="button" wire:click="move({{ $block->id }}, -1)" @disabled($loop->first) class="rounded px-1 text-muted hover:text-ink disabled:opacity-30" aria-label="Yuxarı">▲</button>
                            <button type="button" wire:click="move({{ $block->id }}, 1)" @disabled($loop->last) class="rounded px-1 text-muted hover:text-ink disabled:opacity-30" aria-label="Aşağı">▼</button>
                        </div>
                    @else
                        {{ $loop->iteration }}
                    @endif
                </td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $types[$block->type] ?? $block->type }}</td>
                <td class="px-4 py-3">
                    @if ($block->type === 'image' && $block->image_path)
                        <img src="{{ $block->imageUrl() }}" alt="" class="h-14 w-24 rounded-lg object-cover">
                    @elseif ($block->type === 'video' && $block->youtube_id)
                        <a href="https://www.youtube.com/watch?v={{ $block->youtube_id }}" target="_blank" rel="noopener noreferrer">
                            <img src="https://i.ytimg.com/vi/{{ $block->youtube_id }}/mqdefault.jpg" alt="Video önizləməsi" class="h-14 w-24 rounded-lg object-cover">
                        </a>
                    @else
                        <span class="text-xs text-muted">—</span>
                    @endif
                </td>
                <td class="px-4 py-3">
                    <p class="font-semibold">{{ $block->title ?: '—' }}</p>
                    <p class="max-w-md truncate text-xs text-muted">{{ $block->body }}</p>
                    @if ($block->type !== 'text' && $block->layout !== 'full')<p class="text-xs text-muted">{{ $layouts[$block->layout] }}</p>@endif
                </td>
                <td class="px-4 py-3"><x-admin.status-badge :active="$block->status" /></td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $block->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                        @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $block->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-admin.table>

    <x-admin.modal wire:model="showForm" :title="($blockId ? 'Bloku redaktə et' : 'Yeni blok').' — '.($types[$type] ?? '')" max-width="max-w-2xl">
        <form wire:submit="save" class="grid gap-4">
            <x-admin.field label="Növ" for="block-type" error="type" required>
                <x-admin.select id="block-type" wire:model.live="type">
                    @foreach ($types as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>

            @if ($type === 'video')
                <x-admin.field label="YouTube linki" for="block-youtube" error="youtube" required>
                    <x-admin.input id="block-youtube" wire:model="youtube" placeholder="https://www.youtube.com/watch?v=… və ya https://youtu.be/…" :invalid="$errors->has('youtube')" />
                </x-admin.field>
            @endif

            @if ($type === 'image')
                <x-admin.field label="Şəkil (JPG, PNG, WEBP, maks. 5 MB)" for="block-image" error="image" :required="! $currentImage">
                    <input id="block-image" type="file" wire:model="image" accept="image/jpeg,image/png,image/webp" class="text-sm">
                </x-admin.field>
                <div wire:loading wire:target="image" class="text-xs text-muted">Yüklənir…</div>
                @if ($image && ! $errors->has('image'))
                    <img src="{{ $image->temporaryUrl() }}" alt="" class="max-h-48 rounded-xl object-contain">
                @elseif ($currentImage)
                    <img src="{{ $currentImage }}" alt="" class="max-h-48 rounded-xl object-contain">
                @endif
            @endif

            <x-admin.field label="Başlıq" for="block-title" error="title">
                <x-admin.input id="block-title" wire:model="title" :invalid="$errors->has('title')" />
            </x-admin.field>
            <x-admin.field :label="$type === 'text' ? 'Mətn' : 'Mətn (istəyə görə, şəkil/videonun yanında və ya altında)'" for="block-body" error="body">
                <x-admin.textarea id="block-body" wire:model="body" rows="6" :invalid="$errors->has('body')" />
            </x-admin.field>

            @if ($type !== 'text')
                <x-admin.field label="Yerləşmə" for="block-layout" error="layout" required>
                    <x-admin.select id="block-layout" wire:model="layout">
                        @foreach ($layouts as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                    </x-admin.select>
                </x-admin.field>
            @endif

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="status" class="size-4 accent-brand"> Aktiv (saytda göstərilir)
            </label>

            <div class="flex justify-end gap-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save,image">Yadda saxla</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.confirm-delete />
</div>
