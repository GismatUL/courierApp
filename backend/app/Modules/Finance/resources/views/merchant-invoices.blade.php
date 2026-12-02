<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Çatdırılmış və qaytarılmış paketlər üzrə: Ödəniləcək = Nağd toplama − Ümumi qiymət (çatdırılma + qaytarma haqları).</p>
        @can('invoice_generate_menually')
            <x-admin.button wire:click="openGenerate"><x-admin.icon name="plus" class="size-4" /> Faktura yarat</x-admin.button>
        @endcan
    </div>

    <x-admin.table :empty="$invoices->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">#</th>
            <th class="px-4 py-3">Faktura ID</th>
            <th class="px-4 py-3">Faktura tarixi</th>
            <th class="px-4 py-3 text-right">Ümumi qiymət</th>
            <th class="px-4 py-3 text-right">Nağd toplama</th>
            <th class="px-4 py-3 text-right">Ödəniləcək</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3">Vəziyyət yeniləmə</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($invoices as $invoice)
            @php($paid = $invoice->status === \App\Modules\Finance\Enums\InvoiceStatus::Paid)
            <tr wire:key="invoice-{{ $invoice->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 text-muted">{{ $invoice->id }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $invoice->invoice_no }}<p class="font-sans text-muted">{{ $invoice->parcels_count }} paket · {{ $invoice->period_to->format('d.m.Y') }}-dək</p></td>
                <td class="px-4 py-3 text-xs">{{ $invoice->date->format('d.m.Y') }}</td>
                <td class="px-4 py-3 text-right">{{ number_format((float) $invoice->total, 2) }} ₼</td>
                <td class="px-4 py-3 text-right">{{ number_format((float) $invoice->cash_collection, 2) }} ₼</td>
                <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $invoice->payable, 2) }} ₼</td>
                <td class="px-4 py-3">
                    <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-green-50 text-green-700' => $paid, 'bg-amber-50 text-amber-700' => ! $paid])>{{ $invoice->status->label() }}</span>
                </td>
                <td class="px-4 py-3">
                    @can('invoice_status_update')
                        @if ($paid)
                            <x-admin.button variant="ghost" size="sm" wire:click="reopen({{ $invoice->id }})" wire:confirm="Ödəniş geri alınsın?">Ödənilməmiş et</x-admin.button>
                        @else
                            <x-admin.button variant="secondary" size="sm" wire:click="openPay({{ $invoice->id }})">Ödənildi</x-admin.button>
                        @endif
                    @endcan
                </td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        <x-admin.button variant="ghost" size="sm" :href="route('admin.invoices.show', $invoice)" target="_blank" aria-label="Bax və çap et"><x-admin.icon name="printer" class="size-4" /></x-admin.button>
                        @if (! $paid && auth()->user()->can('invoice_generate_menually'))
                            <x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $invoice->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach

        @if ($invoices->hasPages())
            <x-slot:footer>{{ $invoices->links() }}</x-slot:footer>
        @endif
    </x-admin.table>

    <x-admin.modal wire:model="generating" title="Faktura yarat">
        <form wire:submit="generate" class="flex flex-col gap-4">
            <x-admin.field label="Tarixədək" for="inv-until" error="until" required hint="Bu tarixədək çatdırılmış / qaytarılmış və fakturaya düşməmiş paketlər daxil edilir.">
                <x-admin.input id="inv-until" type="date" wire:model.live="until" :invalid="$errors->has('until')" />
            </x-admin.field>
            @if ($preview)
                <div class="grid grid-cols-3 gap-2 text-center text-sm">
                    <div class="rounded-xl bg-surface p-3"><p class="text-xs text-muted">Paket</p><b>{{ $preview['count'] }}</b></div>
                    <div class="rounded-xl bg-surface p-3"><p class="text-xs text-muted">Nağd toplama</p><b>{{ number_format($preview['collected'], 2) }} ₼</b></div>
                    <div class="rounded-xl bg-surface p-3"><p class="text-xs text-muted">Ödəniləcək</p><b>{{ number_format($preview['collected'] - $preview['charge'], 2) }} ₼</b></div>
                </div>
            @endif
            <x-admin.field label="Qeyd" for="inv-note" error="note">
                <x-admin.textarea id="inv-note" wire:model="note" rows="2" />
            </x-admin.field>
            <div class="flex justify-end gap-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="generate">Yarat</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    @if ($paying)
        <x-admin.modal wire:model="payingId" :title="'Ödəniş: '.$paying->invoice_no">
            <form wire:submit="pay" class="flex flex-col gap-4">
                <p class="text-sm">Ödəniləcək: <b>{{ number_format((float) $paying->payable, 2) }} ₼</b>
                    @if ((float) $paying->payable < 0) <span class="text-muted">(partnyor bizə borcludur — məbləğ hesaba daxil olur)</span>@endif
                </p>
                @if ((float) $paying->payable != 0)
                    <x-admin.field :label="(float) $paying->payable > 0 ? 'Hesabdan' : 'Hesaba'" for="pay-account" error="accountId" required>
                        <x-admin.select id="pay-account" wire:model="accountId" placeholder="Seçin" :invalid="$errors->has('accountId')">
                            @foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->label() }}</option>@endforeach
                        </x-admin.select>
                    </x-admin.field>
                @endif
                <x-admin.field label="Tarix" for="pay-date" error="paidDate" required>
                    <x-admin.input id="pay-date" type="date" wire:model="paidDate" :invalid="$errors->has('paidDate')" />
                </x-admin.field>
                <div class="flex justify-end gap-2">
                    <x-admin.button variant="secondary" wire:click="$set('payingId', null)">İmtina</x-admin.button>
                    <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="pay">Ödənildi</x-admin.button>
                </div>
            </form>
        </x-admin.modal>
    @endif

    <x-admin.confirm-delete />
</div>
