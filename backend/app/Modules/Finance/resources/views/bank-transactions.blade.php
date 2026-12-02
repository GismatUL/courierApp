<div class="flex flex-col gap-5">
    <x-admin.page-header description="Avtomatik maliyyə jurnalı: gəlir, xərc, maaş və faktura ödənişləri, hər çatdırılmanın çatdırılma haqqı. Yalnız baxış.">
        <x-admin.button variant="secondary" :href="$exportUrl">Excel</x-admin.button>
    </x-admin.page-header>

    <x-admin.filters>
        <x-admin.field label="Tarixdən" for="f-from" class="w-full sm:w-40"><x-admin.input id="f-from" type="date" wire:model.live="from" /></x-admin.field>
        <x-admin.field label="Tarixədək" for="f-to" class="w-full sm:w-40"><x-admin.input id="f-to" type="date" wire:model.live="to" /></x-admin.field>
        <x-admin.field label="Növ" for="f-type" class="w-full sm:w-36">
            <x-admin.select id="f-type" wire:model.live="type" placeholder="Hamısı">
                @foreach ($types as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Hesab" for="f-account" class="w-full sm:w-56">
            <x-admin.select id="f-account" wire:model.live="account" placeholder="Hamısı">
                @foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->holder_name }} ({{ $a->gateway->label() }})</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <div class="ml-auto flex gap-3 self-end text-sm">
            <span class="rounded-xl bg-surface px-3 py-2">Gəlir: <b>{{ number_format((float) ($totals['income'] ?? 0), 2) }} ₼</b></span>
            <span class="rounded-xl bg-surface px-3 py-2">Xərc: <b>{{ number_format((float) ($totals['expense'] ?? 0), 2) }} ₼</b></span>
        </div>
    </x-admin.filters>

    <x-admin.table :empty="$transactions->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">#</th>
            <th class="px-4 py-3">Hesab nömrəsi</th>
            <th class="px-4 py-3">Ad</th>
            <th class="px-4 py-3">Növ</th>
            <th class="px-4 py-3">Mərkəz</th>
            <th class="px-4 py-3">Kuryer</th>
            <th class="px-4 py-3">Partnyor</th>
            <th class="px-4 py-3 text-right">Məbləğ</th>
            <th class="px-4 py-3">Tarix</th>
            <th class="px-4 py-3">Qeyd</th>
        </x-slot:head>

        @foreach ($transactions as $t)
            <tr wire:key="tx-{{ $t->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 text-muted">{{ $t->id }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $t->account?->account_no ?? '—' }}</td>
                <td class="px-4 py-3 text-xs">{{ $t->account?->holder_name ?? '—' }}</td>
                <td class="px-4 py-3">
                    <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-green-50 text-green-700' => $t->type->value === 'income', 'bg-red-50 text-red-700' => $t->type->value === 'expense'])>{{ $t->type->label() }}</span>
                </td>
                <td class="px-4 py-3 text-xs">{{ $t->hub?->name }}</td>
                <td class="px-4 py-3 text-xs">{{ $t->courier?->user->name }}</td>
                <td class="px-4 py-3 text-xs">{{ $t->merchant?->business_name }}</td>
                <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $t->amount, 2) }} ₼</td>
                <td class="px-4 py-3 text-xs">{{ $t->date->format('d.m.Y') }}</td>
                <td class="px-4 py-3 text-xs text-muted">{{ $t->note }}</td>
            </tr>
        @endforeach

        @if ($transactions->hasPages())
            <x-slot:footer>{{ $transactions->links() }}</x-slot:footer>
        @endif
    </x-admin.table>
</div>
