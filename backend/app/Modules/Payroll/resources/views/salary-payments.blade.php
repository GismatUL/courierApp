<div class="flex flex-col gap-5">
    <x-admin.page-header description="Maaş ödənişləri. Ödəniş seçilmiş hesabdan çıxılır və tam ödəndikdə maaş “Ödənilmiş” olur.">
        @if ($this->can('create'))<x-admin.button wire:click="create"><x-admin.icon name="plus" class="size-4" /> Ödəniş</x-admin.button>@endif
    </x-admin.page-header>

    <x-admin.filters>
        <x-admin.field label="İstifadəçi" for="f-user" class="w-full sm:w-56">
            <x-admin.select id="f-user" wire:model.live="userId" placeholder="Hamısı">
                @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Ay" for="f-month" class="w-full sm:w-44"><x-admin.input id="f-month" type="month" wire:model.live="month" /></x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$payments->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">#</th>
            <th class="px-4 py-3">İstifadəçi</th>
            <th class="px-4 py-3">Hesabdan</th>
            <th class="px-4 py-3">Ay</th>
            <th class="px-4 py-3">Tarix</th>
            <th class="px-4 py-3">Qeyd</th>
            <th class="px-4 py-3 text-right">Məbləğ</th>
            <th class="px-4 py-3 text-right">Əməliyyat</th>
        </x-slot:head>

        @foreach ($payments as $p)
            <tr wire:key="sp-{{ $p->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 text-muted">{{ $p->id }}</td>
                <td class="px-4 py-3 font-semibold">{{ $p->user->name }}</td>
                <td class="px-4 py-3 text-xs">{{ $p->account->holder_name }} ({{ $p->account->gateway->label() }})</td>
                <td class="px-4 py-3">{{ $p->month->format('m.Y') }}</td>
                <td class="px-4 py-3 text-xs">{{ $p->date->format('d.m.Y') }}</td>
                <td class="px-4 py-3 text-xs text-muted">{{ $p->note }}</td>
                <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $p->amount, 2) }} ₼</td>
                <td class="px-4 py-3">
                    @if ($this->can('delete'))
                        <div class="flex justify-end"><x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $p->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button></div>
                    @endif
                </td>
            </tr>
        @endforeach

        @if ($payments->hasPages())
            <x-slot:footer>{{ $payments->links() }}</x-slot:footer>
        @endif
    </x-admin.table>

    <x-admin.modal wire:model="showForm" title="Maaş ödənişi">
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            <x-admin.field label="İstifadəçi" for="sp-user" error="formUserId" required class="sm:col-span-2">
                <x-admin.select id="sp-user" wire:model.live="formUserId" placeholder="Seçin" :invalid="$errors->has('formUserId')">
                    @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            <x-admin.field label="Ay" for="sp-month" error="formMonth" required>
                <x-admin.input id="sp-month" type="month" wire:model.live="formMonth" :invalid="$errors->has('formMonth')" />
            </x-admin.field>
            <x-admin.field label="Tarix" for="sp-date" error="formDate" required>
                <x-admin.input id="sp-date" type="date" wire:model="formDate" :invalid="$errors->has('formDate')" />
            </x-admin.field>
            @if ($formUserId !== '' && $formMonth !== '')
                <p class="rounded-xl bg-surface px-4 py-2 text-xs sm:col-span-2">
                    @if ($generate)
                        Hesablanmış: <b>{{ number_format((float) $generate->amount, 2) }} ₼</b> · ödənilib: {{ number_format($paid, 2) }} ₼ · qalıq: <b>{{ number_format((float) $generate->amount - $paid, 2) }} ₼</b>
                    @else
                        Bu ay üçün maaş yaradılmayıb — əvvəlcə “Əmək haqqı yaradın”.
                    @endif
                </p>
            @endif
            <x-admin.field label="Hesabdan" for="sp-account" error="formAccountId" required>
                <x-admin.select id="sp-account" wire:model="formAccountId" placeholder="Seçin" :invalid="$errors->has('formAccountId')">
                    @foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->label() }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            <x-admin.field label="Məbləğ (₼)" for="sp-amount" error="formAmount" required>
                <x-admin.input id="sp-amount" wire:model="formAmount" inputmode="decimal" :invalid="$errors->has('formAmount')" />
            </x-admin.field>
            <x-admin.field label="Qeyd" for="sp-note" error="formNote" class="sm:col-span-2">
                <x-admin.textarea id="sp-note" wire:model="formNote" rows="2" />
            </x-admin.field>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Ödə</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.confirm-delete />
</div>
