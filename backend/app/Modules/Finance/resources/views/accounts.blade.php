<div class="flex flex-col gap-5">
    <x-admin.page-header description="Kassalar və bank hesabları. Balans yalnız gəlir, xərc, maaş və faktura ödənişləri ilə dəyişir.">
        @if ($this->can('create'))<x-admin.button wire:click="create"><x-admin.icon name="plus" class="size-4" /> Əlavə et</x-admin.button>@endif
    </x-admin.page-header>

    <x-admin.filters>
        <x-admin.field label="Hesab" for="f-q" class="w-full sm:w-64">
            <x-admin.input id="f-q" wire:model.live.debounce.300ms="search" placeholder="Sahib və ya hesab nömrəsi…" />
        </x-admin.field>
        <div class="ml-auto self-end rounded-xl bg-surface px-4 py-2 text-sm">Aktiv hesablar üzrə cəmi: <b>{{ number_format($total, 2) }} ₼</b></div>
    </x-admin.filters>

    <x-admin.table :empty="$accounts->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">#</th>
            <th class="px-4 py-3">Hesab məlumatları</th>
            <th class="px-4 py-3 text-right">Cari balans</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Əməliyyat</th>
        </x-slot:head>

        @foreach ($accounts as $account)
            <tr wire:key="account-{{ $account->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 text-muted">{{ $account->id }}</td>
                <td class="px-4 py-3">
                    <p class="font-semibold">{{ $account->holder_name }} <span class="text-xs font-normal text-muted">({{ $account->gateway->label() }})</span></p>
                    <p class="text-xs text-muted">
                        {{ \App\Modules\Finance\Models\Account::TYPES[$account->type] ?? $account->type }}@if ($account->user) · {{ $account->user->name }}@endif
                        @if ($account->bank) · {{ $account->bank }}@endif
                        @if ($account->account_no) · <span class="font-mono">{{ $account->account_no }}</span>@endif
                        @if ($account->mobile) · {{ $account->mobile }}@endif
                    </p>
                </td>
                <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $account->balance, 2) }} ₼</td>
                <td class="px-4 py-3"><x-admin.status-badge :active="$account->status" /></td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $account->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                        @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $account->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach

        @if ($accounts->hasPages())
            <x-slot:footer>{{ $accounts->links() }}</x-slot:footer>
        @endif
    </x-admin.table>

    <x-admin.modal wire:model="showForm" :title="$form->id ? 'Hesabı redaktə et' : 'Yeni hesab'" max-width="max-w-2xl">
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            <x-admin.field label="Növ" for="a-type" error="form.type" required>
                <x-admin.select id="a-type" wire:model.live="form.type" :invalid="$errors->has('form.type')">
                    @foreach (\App\Modules\Finance\Models\Account::TYPES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            @if ($form->type === 'user')
                <x-admin.field label="İstifadəçi" for="a-user" error="form.user_id" required>
                    <x-admin.select id="a-user" wire:model="form.user_id" placeholder="Seçin" :invalid="$errors->has('form.user_id')">
                        @foreach ($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach
                    </x-admin.select>
                </x-admin.field>
            @else
                <div class="hidden sm:block"></div>
            @endif
            <x-admin.field label="Ödəniş üsulu" for="a-gateway" error="form.gateway" required>
                <x-admin.select id="a-gateway" wire:model.live="form.gateway" :invalid="$errors->has('form.gateway')">
                    @foreach ($gateways as $gateway)<option value="{{ $gateway->value }}">{{ $gateway->label() }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            <x-admin.field label="Hesab sahibi" for="a-holder" error="form.holder_name" required>
                <x-admin.input id="a-holder" wire:model="form.holder_name" :invalid="$errors->has('form.holder_name')" />
            </x-admin.field>
            @if ($form->gateway !== 'cash')
                <x-admin.field label="Hesab nömrəsi / IBAN" for="a-no" error="form.account_no" required>
                    <x-admin.input id="a-no" wire:model="form.account_no" class="font-mono" :invalid="$errors->has('form.account_no')" />
                </x-admin.field>
                <x-admin.field label="Bank" for="a-bank" error="form.bank" :required="$form->gateway === 'bank'">
                    <x-admin.select id="a-bank" wire:model="form.bank" placeholder="Seçin" :invalid="$errors->has('form.bank')">
                        @foreach ($banks as $bank)<option value="{{ $bank }}">{{ $bank }}</option>@endforeach
                    </x-admin.select>
                </x-admin.field>
                <x-admin.field label="Filial" for="a-branch" error="form.branch_name">
                    <x-admin.input id="a-branch" wire:model="form.branch_name" :invalid="$errors->has('form.branch_name')" />
                </x-admin.field>
            @endif
            <x-admin.field label="Mobil" for="a-mobile" error="form.mobile">
                <x-admin.input id="a-mobile" wire:model="form.mobile" inputmode="tel" :invalid="$errors->has('form.mobile')" />
            </x-admin.field>
            <x-admin.field label="Hesab növü" for="a-atype" error="form.account_type">
                <x-admin.select id="a-atype" wire:model="form.account_type" placeholder="—" :invalid="$errors->has('form.account_type')">
                    @foreach (\App\Modules\Finance\Models\Account::ACCOUNT_TYPES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            <x-admin.field label="Açılış balansı (₼)" for="a-opening" error="form.opening_balance" :required="! $form->id" :hint="$form->id ? 'Yaradıldıqdan sonra dəyişdirilmir.' : null">
                <x-admin.input id="a-opening" wire:model="form.opening_balance" inputmode="decimal" :disabled="(bool) $form->id" :invalid="$errors->has('form.opening_balance')" />
            </x-admin.field>
            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input type="checkbox" wire:model="form.status" class="size-4 accent-brand"> Aktiv
            </label>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.confirm-delete />
</div>
