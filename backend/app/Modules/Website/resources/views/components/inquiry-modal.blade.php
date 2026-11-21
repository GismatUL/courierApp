@props(['form', 'statuses'])

{{-- Status + internal note of a business lead / courier application. --}}
<x-admin.modal wire:model="showForm" title="Müraciəti emal et">
    <form wire:submit="save" class="grid gap-4">
        <x-admin.field label="Status" for="inquiry-status" error="form.status" required>
            <x-admin.select id="inquiry-status" wire:model="form.status" :invalid="$errors->has('form.status')">
                @foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Qeyd" for="inquiry-note" error="form.note">
            <x-admin.textarea id="inquiry-note" wire:model="form.note" :invalid="$errors->has('form.note')" />
        </x-admin.field>
        <div class="flex justify-end gap-2">
            <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
            <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button>
        </div>
    </form>
</x-admin.modal>
