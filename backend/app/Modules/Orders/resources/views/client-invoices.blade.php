<div class="flex flex-col gap-5">
    <x-admin.page-header description="Biznes hesablarının aylıq hesab-fakturaları: ay ərzində çatdırılmış sayt sifarişləri və ödəniş üsuluna görə cəmlər. Hər ayın 1-i avtomatik yaradılır." />

    <x-admin.filters>
        <x-admin.field label="Axtarış" for="f-search" class="w-full sm:w-56">
            <x-admin.input id="f-search" wire:model.live.debounce.300ms="search" placeholder="Nömrə, müştəri, telefon…" />
        </x-admin.field>
        @if ($this->can('create'))
            <form wire:submit="issue" class="flex items-end gap-2">
                <x-admin.field label="Ay" for="f-month" error="month" class="w-full sm:w-40">
                    <x-admin.input id="f-month" type="month" wire:model="month" :invalid="$errors->has('month')" />
                </x-admin.field>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="issue">Hesab-faktura yarat</x-admin.button>
            </form>
        @endif
    </x-admin.filters>

    <x-admin.table :empty="$invoices->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">Nömrə</th>
            <th class="px-4 py-3">Müştəri</th>
            <th class="px-4 py-3">Dövr</th>
            <th class="px-4 py-3">Sifariş</th>
            <th class="px-4 py-3">Ödəniş üsulları</th>
            <th class="px-4 py-3 text-right">Cəmi</th>
        </x-slot:head>

        @foreach ($invoices as $invoice)
            <tr wire:key="invoice-{{ $invoice->id }}" class="hover:bg-surface/50">
                <td class="whitespace-nowrap px-4 py-3 font-mono font-semibold">{{ $invoice->number }}</td>
                <td class="px-4 py-3">{{ $invoice->client?->name ?? '—' }} <span class="text-muted">{{ $invoice->client?->phone }}</span></td>
                <td class="whitespace-nowrap px-4 py-3">{{ $invoice->period->format('m.Y') }}</td>
                <td class="px-4 py-3">{{ $invoice->orders_count }}</td>
                <td class="px-4 py-3 text-muted">
                    @foreach ($invoice->totals_by_method as $method => $sum)
                        <span class="whitespace-nowrap">{{ ['cash' => 'Nağd', 'card' => 'Kart', 'balance' => 'Balans'][$method] ?? $method }}: {{ number_format((float) $sum, 2, ',', ' ') }} ₼</span>@if (! $loop->last) · @endif
                    @endforeach
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">{{ number_format((float) $invoice->total, 2, ',', ' ') }} ₼</td>
            </tr>
        @endforeach

        <x-slot:footer>{{ $invoices->links() }}</x-slot:footer>
    </x-admin.table>
</div>
