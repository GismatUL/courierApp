<div class="flex flex-col gap-5">
    <x-admin.page-header description="Saytdakı kuryer qeydiyyatı. Qəbul edilən namizəd «Kuryer» bölməsində əlavə olunur." />

    <x-admin.filters>
        <x-admin.field label="Status" for="f-status" class="w-full sm:w-44">
            <x-admin.select id="f-status" wire:model.live="status" placeholder="Hamısı">
                @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Şəhər" for="f-city" class="w-full sm:w-40">
            <x-admin.select id="f-city" wire:model.live="cityId" placeholder="Hamısı">
                @foreach ($cities as $city)<option value="{{ $city->id }}">{{ $city->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Nəqliyyat" for="f-vehicle" class="w-full sm:w-40">
            <x-admin.select id="f-vehicle" wire:model.live="vehicle" placeholder="Hamısı">
                @foreach ($vehicles as $v)<option value="{{ $v->value }}">{{ $v->label() }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Axtarış" for="f-search" class="w-full sm:w-56">
            <x-admin.input id="f-search" wire:model.live.debounce.300ms="search" placeholder="Ad, telefon…" />
        </x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$applications->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Tarix</th>
            <th class="px-4 py-3">Ad</th>
            <th class="px-4 py-3">Telefon</th>
            <th class="px-4 py-3">Şəhər</th>
            <th class="px-4 py-3">Nəqliyyat</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3">Məsul</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($applications as $application)
            <tr wire:key="application-{{ $application->id }}" class="hover:bg-surface/50">
                <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $application->created_at->timezone('Asia/Baku')->format('d.m.Y H:i') }}</td>
                <td class="px-4 py-3 font-semibold">{{ $application->name }}</td>
                <td class="whitespace-nowrap px-4 py-3">
                    <a href="tel:{{ $application->phone }}" class="text-brand hover:underline">{{ $application->phone }}</a>
                    <p class="text-xs {{ $application->phone_verified_at ? 'text-emerald-700' : 'text-muted' }}">{{ $application->phone_verified_at ? 'SMS ilə təsdiqlənib' : 'Təsdiqlənməyib' }}</p>
                </td>
                <td class="px-4 py-3">{{ $application->city->name }}</td>
                <td class="px-4 py-3">{{ $application->vehicle->label() }}</td>
                <td class="px-4 py-3">
                    <x-website::status :status="$application->status" />
                    @if ($application->note)<p class="mt-1 max-w-56 truncate text-xs text-muted" title="{{ $application->note }}">{{ $application->note }}</p>@endif
                </td>
                <td class="px-4 py-3 text-muted">{{ $application->handler?->name ?? '—' }}</td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $application->id }})" aria-label="Emal et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                        @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $application->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:footer>{{ $applications->links() }}</x-slot:footer>
    </x-admin.table>

    <x-website::inquiry-modal :form="$form" :statuses="$statuses" />
    <x-admin.confirm-delete />
</div>
