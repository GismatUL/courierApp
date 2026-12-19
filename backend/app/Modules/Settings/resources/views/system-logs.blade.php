<div class="flex flex-col gap-5">
    <x-admin.page-header description="Serverin log faylının son {{ $limit }} yazısı (yenilər yuxarıda). SMS provayderi qoşulana qədər SMS-lər, o cümlədən təsdiq kodları, burada görünür — «Yalnız SMS» seçin.">
        <x-admin.button variant="secondary" wire:click="$refresh" wire:loading.attr="disabled">Yenilə</x-admin.button>
    </x-admin.page-header>

    <x-admin.filters>
        <x-admin.field label="Fayl" for="f-file" class="w-full sm:w-56">
            <x-admin.select id="f-file" wire:model.live="file">
                @foreach ($files as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Səviyyə" for="f-level" class="w-full sm:w-40">
            <x-admin.select id="f-level" wire:model.live="level" placeholder="Hamısı">
                @foreach ($levels as $l)<option value="{{ $l }}">{{ $l }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Axtarış" for="f-search" class="w-full sm:w-56">
            <x-admin.input id="f-search" wire:model.live.debounce.300ms="search" placeholder="Mətn, telefonun son rəqəmləri…" />
        </x-admin.field>
        <label class="flex items-center gap-2 pb-2.5 text-sm">
            <input type="checkbox" wire:model.live="sms" class="size-4 accent-brand"> Yalnız SMS
        </label>
    </x-admin.filters>

    <x-admin.table :empty="empty($entries)">
        <x-slot:head>
            <th class="px-4 py-3">Vaxt</th>
            <th class="px-4 py-3">Səviyyə</th>
            <th class="px-4 py-3">Mesaj</th>
        </x-slot:head>

        @foreach ($entries as $i => $entry)
            <tr wire:key="log-{{ $i }}-{{ md5($entry['message'].$entry['context']) }}" class="align-top hover:bg-surface/50">
                <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $entry['time']?->timezone('Asia/Baku')->format('d.m.Y H:i:s') ?? '—' }}</td>
                <td class="px-4 py-3">
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs font-semibold',
                        'bg-red-100 text-red-700' => in_array($entry['level'], ['emergency', 'alert', 'critical', 'error'], true),
                        'bg-amber-100 text-amber-800' => in_array($entry['level'], ['warning', 'notice'], true),
                        'bg-surface text-muted' => in_array($entry['level'], ['info', 'debug'], true),
                    ])>{{ $entry['level'] }}</span>
                </td>
                <td class="px-4 py-3">
                    @if ($entry['sms'])
                        <p class="font-semibold">SMS → {{ $entry['sms']['to'] }}</p>
                        <p class="mt-0.5">{{ $entry['sms']['text'] }}</p>
                    @else
                        <p class="break-words font-semibold">{{ \Illuminate\Support\Str::limit($entry['message'], 500) }}</p>
                        @if ($entry['context'] !== '')
                            <details class="mt-1">
                                <summary class="cursor-pointer text-xs text-muted">Ətraflı</summary>
                                <pre class="mt-1 max-h-80 overflow-auto whitespace-pre-wrap break-all rounded-lg bg-surface p-2 font-mono text-xs">{{ \Illuminate\Support\Str::limit($entry['context'], 20000) }}</pre>
                            </details>
                        @endif
                    @endif
                </td>
            </tr>
        @endforeach
    </x-admin.table>
</div>
