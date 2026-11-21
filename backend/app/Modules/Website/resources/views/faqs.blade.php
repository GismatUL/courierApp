<div class="flex flex-col gap-5">
    <x-admin.page-header description="Ana səhifədəki suallar. Qısa sual və cavab mobil versiyada göstərilir; boşdursa əsas mətn göstərilir.">
        @if ($this->can('create'))<x-admin.button wire:click="create"><x-admin.icon name="plus" class="size-4" /> Əlavə et</x-admin.button>@endif
    </x-admin.page-header>

    <x-admin.table :empty="$faqs->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Sıra</th>
            <th class="px-4 py-3">Sual</th>
            <th class="px-4 py-3">Cavab</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($faqs as $faq)
            <tr wire:key="faq-{{ $faq->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 text-muted">{{ $faq->position }}</td>
                <td class="px-4 py-3">
                    <p class="font-semibold">{{ $faq->question }}</p>
                    @if ($faq->question_short && $faq->question_short !== $faq->question)<p class="text-xs text-muted">Mobil: {{ $faq->question_short }}</p>@endif
                </td>
                <td class="max-w-md px-4 py-3 text-muted"><p class="line-clamp-2">{{ $faq->answer }}</p></td>
                <td class="px-4 py-3"><x-admin.status-badge :active="$faq->status" /></td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $faq->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                        @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $faq->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-admin.table>

    <x-admin.modal wire:model="showForm" :title="$form->id ? 'Sualı redaktə et' : 'Yeni sual'">
        <form wire:submit="save" class="grid gap-4">
            <x-admin.field label="Sual" for="faq-question" error="form.question" required>
                <x-admin.input id="faq-question" wire:model="form.question" :invalid="$errors->has('form.question')" />
            </x-admin.field>
            <x-admin.field label="Qısa sual (mobil)" for="faq-short" error="form.question_short">
                <x-admin.input id="faq-short" wire:model="form.question_short" :invalid="$errors->has('form.question_short')" />
            </x-admin.field>
            <x-admin.field label="Cavab" for="faq-answer" error="form.answer" required>
                <x-admin.textarea id="faq-answer" rows="4" wire:model="form.answer" :invalid="$errors->has('form.answer')" />
            </x-admin.field>
            <x-admin.field label="Qısa cavab (mobil)" for="faq-answer-short" error="form.answer_short">
                <x-admin.textarea id="faq-answer-short" rows="2" wire:model="form.answer_short" :invalid="$errors->has('form.answer_short')" />
            </x-admin.field>
            <x-admin.field label="Sıra" for="faq-position" error="form.position" required>
                <x-admin.input id="faq-position" type="number" min="0" wire:model="form.position" :invalid="$errors->has('form.position')" />
            </x-admin.field>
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
