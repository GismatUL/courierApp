<div class="flex flex-col gap-5">
    <x-admin.page-header description="Saytdakı «Sizinlə əlaqə saxlayaq» formu. Menecer zəng edib nəticəni statusda qeyd edir." />

    <x-admin.filters>
        <x-admin.field label="Status" for="f-status" class="w-full sm:w-44">
            <x-admin.select id="f-status" wire:model.live="status" placeholder="Hamısı">
                @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Aylıq həcm" for="f-volume" class="w-full sm:w-36">
            <x-admin.select id="f-volume" wire:model.live="volume" placeholder="Hamısı">
                @foreach ($volumes as $v)<option value="{{ $v->value }}">{{ $v->label() }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Axtarış" for="f-search" class="w-full sm:w-56">
            <x-admin.input id="f-search" wire:model.live.debounce.300ms="search" placeholder="Ad, şirkət, telefon…" />
        </x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$leads->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Tarix</th>
            <th class="px-4 py-3">Ad</th>
            <th class="px-4 py-3">Şirkət</th>
            <th class="px-4 py-3">Telefon</th>
            <th class="px-4 py-3">Aylıq həcm</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3">Məsul</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($leads as $lead)
            <tr wire:key="lead-{{ $lead->id }}" class="hover:bg-surface/50">
                <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $lead->created_at->timezone('Asia/Baku')->format('d.m.Y H:i') }}</td>
                <td class="px-4 py-3 font-semibold">{{ $lead->name }}</td>
                <td class="px-4 py-3">{{ $lead->company }}</td>
                <td class="whitespace-nowrap px-4 py-3"><a href="tel:{{ $lead->phone }}" class="text-brand hover:underline">{{ $lead->phone }}</a></td>
                <td class="px-4 py-3">{{ $lead->monthly_volume->label() }}</td>
                <td class="px-4 py-3">
                    <x-website::status :status="$lead->status" />
                    @if ($lead->note)<p class="mt-1 max-w-56 truncate text-xs text-muted" title="{{ $lead->note }}">{{ $lead->note }}</p>@endif
                </td>
                <td class="px-4 py-3 text-muted">{{ $lead->handler?->name ?? '—' }}</td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $lead->id }})" aria-label="Emal et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                        @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $lead->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:footer>{{ $leads->links() }}</x-slot:footer>
    </x-admin.table>

    <x-website::inquiry-modal :form="$form" :statuses="$statuses" />
    <x-admin.confirm-delete />
</div>
