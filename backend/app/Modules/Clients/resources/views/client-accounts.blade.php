<div class="flex flex-col gap-5">
    <x-admin.page-header description="Saytda telefonla qeydiyyatdan keçən fərdi və biznes müştərilər. Deaktiv edilən hesab növbəti sorğuda saytdan çıxarılır." />

    <x-admin.filters>
        <x-admin.field label="Növ" for="f-type" class="w-full sm:w-36">
            <x-admin.select id="f-type" wire:model.live="type" placeholder="Hamısı">
                @foreach ($types as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Status" for="f-status" class="w-full sm:w-36">
            <x-admin.select id="f-status" wire:model.live="status" placeholder="Hamısı">
                <option value="1">Aktiv</option>
                <option value="0">Passiv</option>
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Axtarış" for="f-search" class="w-full sm:w-56">
            <x-admin.input id="f-search" wire:model.live.debounce.300ms="search" placeholder="Ad, telefon, email…" />
        </x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$accounts->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">Ad</th>
            <th class="px-4 py-3">Telefon</th>
            <th class="px-4 py-3">Email</th>
            <th class="px-4 py-3">Növ</th>
            <th class="px-4 py-3">Merçant / komanda</th>
            <th class="px-4 py-3 text-right">Balans</th>
            <th class="px-4 py-3">Ünvanlar</th>
            <th class="px-4 py-3">Qeydiyyat</th>
            <th class="px-4 py-3">Son giriş</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Fəaliyyətlər</th>
        </x-slot:head>

        @foreach ($accounts as $account)
            <tr wire:key="account-{{ $account->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 text-muted">{{ $account->id }}</td>
                <td class="px-4 py-3 font-semibold">{{ $account->name ?? '—' }}</td>
                <td class="whitespace-nowrap px-4 py-3">{{ $account->phone }}</td>
                <td class="px-4 py-3">{{ $account->email ?? '—' }}</td>
                <td class="px-4 py-3">{{ $account->type->label() }}</td>
                <td class="px-4 py-3">
                    @if ($account->business_id)
                        <span class="text-muted">{{ $account->team_role?->label() }} · {{ $account->business?->name ?? '#'.$account->business_id }}</span>
                    @elseif ($account->type === \App\Modules\Clients\Enums\AccountType::Business)
                        @if ($this->can('update'))
                            <x-admin.select id="merchant-{{ $account->id }}" aria-label="Merçant" placeholder="— bağlı deyil —"
                                            wire:change="linkMerchant({{ $account->id }}, $event.target.value)">
                                @foreach ($merchants as $id => $merchantName)
                                    <option value="{{ $id }}" @selected($account->merchant_id === $id)>{{ $merchantName }}</option>
                                @endforeach
                            </x-admin.select>
                        @else
                            {{ $account->merchant?->business_name ?? '—' }}
                        @endif
                        @if ($account->members_count)<span class="text-xs text-muted">{{ $account->members_count }} üzv</span>@endif
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right">
                    @if ($account->business_id)
                        <span class="text-muted">—</span>
                    @else
                        {{ number_format((float) $account->balance, 2, ',', ' ') }} ₼
                    @endif
                </td>
                <td class="px-4 py-3">{{ $account->addresses_count }}</td>
                <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $account->created_at->timezone('Asia/Baku')->format('d.m.Y H:i') }}</td>
                <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $account->last_login_at?->timezone('Asia/Baku')->format('d.m.Y H:i') ?? '—' }}</td>
                <td class="px-4 py-3"><x-admin.status-badge :active="$account->status" /></td>
                <td class="whitespace-nowrap px-4 py-3 text-right">
                    @if ($this->can('wallet') && ! $account->business_id)
                        <x-admin.button variant="ghost" size="sm" wire:click="openWallet({{ $account->id }})">Balans</x-admin.button>
                    @endif
                    @if ($this->can('update'))
                        <x-admin.button variant="ghost" size="sm" wire:click="toggleStatus({{ $account->id }})" wire:confirm="{{ $account->status ? 'Hesab deaktiv edilsin?' : 'Hesab aktiv edilsin?' }}">
                            {{ $account->status ? 'Deaktiv et' : 'Aktiv et' }}
                        </x-admin.button>
                    @endif
                </td>
            </tr>
        @endforeach

        <x-slot:footer>{{ $accounts->links() }}</x-slot:footer>
    </x-admin.table>

    @if ($this->can('wallet'))
        <x-admin.modal wire:model="showWallet" title="Balansa düzəliş">
            <form wire:submit="adjustBalance" class="flex flex-col gap-4">
                <x-admin.field label="Məbləğ, ₼ (+ artırır, − azaldır)" for="wallet-amount" error="walletAmount" required>
                    <x-admin.input id="wallet-amount" inputmode="decimal" wire:model="walletAmount" placeholder="50.00 və ya -10.00" :invalid="$errors->has('walletAmount')" />
                </x-admin.field>
                <x-admin.field label="Səbəb (müştəri tarixçədə görür)" for="wallet-note" error="walletNote" required>
                    <x-admin.input id="wallet-note" wire:model="walletNote" maxlength="255" placeholder="Bank köçürməsi, 12.11.2026" :invalid="$errors->has('walletNote')" />
                </x-admin.field>
                <div class="flex justify-end gap-2">
                    <x-admin.button variant="secondary" type="button" wire:click="$set('showWallet', false)">İmtina</x-admin.button>
                    <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="adjustBalance">Yadda saxla</x-admin.button>
                </div>
            </form>
        </x-admin.modal>
    @endif
</div>
