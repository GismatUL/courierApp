@php($readonly = ! $this->can('update'))
<div class="flex flex-col gap-5">
    <x-admin.page-header description="Saytın marketinq səhifələrindəki mətnlər. Boş saxlanılan mətn saytda göstərilmir. Siyahı sahələrində hər sətir bir elementdir, hissələr « | » ilə ayrılır. Dəyişikliklər saytda 5 dəqiqə ərzində görünür." />

    <nav class="flex flex-wrap gap-2" aria-label="Səhifələr">
        @foreach ($groups as $key => $label)
            <button type="button" wire:click="show('{{ $key }}')" wire:key="tab-{{ $key }}" @class([
                'rounded-xl px-4 py-2 text-sm font-semibold transition-colors',
                'bg-brand text-white' => $group === $key,
                'bg-white text-ink border border-line hover:border-brand' => $group !== $key,
            ]) @if ($group === $key) aria-current="page" @endif>{{ $label }}</button>
        @endforeach
    </nav>

    <form wire:submit="save" class="flex flex-col gap-5">
        <section class="grid gap-5 rounded-2xl border border-line bg-white p-6 lg:grid-cols-2">
            @foreach ($fields as $key => $field)
                @php([$label, $type] = $field)
                @php($hint = $field[3] ?? null)
                @php($changed = ($values[$key] ?? '') !== $defaults[$key])
                <x-admin.field :label="$label" for="text-{{ $key }}" error="values.{{ $key }}" :hint="$hint" wire:key="field-{{ $key }}" :class="$type === 'list' ? 'lg:col-span-2' : ''">
                    @if ($type === 'line')
                        <x-admin.input id="text-{{ $key }}" wire:model="values.{{ $key }}" :disabled="$readonly" :invalid="$errors->has('values.'.$key)" />
                    @else
                        <x-admin.textarea id="text-{{ $key }}" wire:model="values.{{ $key }}" :rows="$type === 'list' ? max(3, substr_count($values[$key] ?? '', "\n") + 2) : 3" :disabled="$readonly" :invalid="$errors->has('values.'.$key)" class="font-mono text-[13px]" />
                    @endif
                    @if ($changed && ! $readonly)
                        <button type="button" wire:click="restore('{{ $key }}')" class="self-start text-xs font-semibold text-brand hover:underline">İlkin mətni qaytar</button>
                    @endif
                </x-admin.field>
            @endforeach
        </section>

        @unless ($readonly)
            <div class="flex justify-end">
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button>
            </div>
        @endunless
    </form>
</div>
