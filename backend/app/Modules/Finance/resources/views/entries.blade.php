@php($income = $kind === 'income')
<div class="flex flex-col gap-5">
    <x-admin.page-header :description="$income ? 'Kassaya daxilolmalar: kuryerdən, partnyordan və digər. Silmək əməliyyatı balansı geri qaytarır.' : 'Hesabdan çıxarışlar. Məbləğ hesabın balansından çox ola bilməz.'">
        @if ($this->can('create'))<x-admin.button wire:click="create"><x-admin.icon name="plus" class="size-4" /> Əlavə et</x-admin.button>@endif
    </x-admin.page-header>

    <x-admin.filters>
        <x-admin.field label="Hesab" for="f-account" class="w-full sm:w-56">
            <x-admin.select id="f-account" wire:model.live="accountId" placeholder="Hamısı">
                @foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->holder_name }} ({{ $account->gateway->label() }})</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        @if ($income)
            <x-admin.field label="Kuryer" for="f-courier" class="w-full sm:w-52">
                <x-admin.select id="f-courier" wire:model.live="courierId" placeholder="Hamısı">
                    @foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->user->name }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
        @endif
        <x-admin.field label="Tarixdən" for="f-from" class="w-full sm:w-40"><x-admin.input id="f-from" type="date" wire:model.live="dateFrom" /></x-admin.field>
        <x-admin.field label="Tarixədək" for="f-to" class="w-full sm:w-40"><x-admin.input id="f-to" type="date" wire:model.live="dateTo" /></x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$entries->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">#</th>
            <th class="px-4 py-3">Hesab başlığı</th>
            <th class="px-4 py-3">Təfərrüatlar</th>
            <th class="px-4 py-3">{{ $income ? 'Hesaba' : 'Hesabdan' }}</th>
            <th class="px-4 py-3">Tarix</th>
            <th class="px-4 py-3">Qaimə</th>
            <th class="px-4 py-3 text-right">Məbləğ</th>
            <th class="px-4 py-3">Qeyd</th>
            <th class="px-4 py-3 text-right">Əməliyyat</th>
        </x-slot:head>

        @foreach ($entries as $entry)
            <tr wire:key="entry-{{ $entry->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 text-muted">{{ $entry->id }}</td>
                <td class="px-4 py-3">
                    <p class="font-semibold">{{ $entry->head->name }}</p>
                    @if ($entry->title)<p class="text-xs text-muted">{{ $entry->title }}</p>@endif
                </td>
                <td class="px-4 py-3 text-xs">
                    {{ $entry->party() ?? '—' }}
                    @if ($entry->pay_type)<span class="text-muted">· {{ $entry->pay_type->label() }}</span>@endif
                    @if ($entry->parcel)<p class="font-mono text-muted">{{ $entry->parcel->tracking_id }}</p>@endif
                </td>
                <td class="px-4 py-3 text-xs">{{ $entry->account->holder_name }} ({{ $entry->account->gateway->label() }})</td>
                <td class="px-4 py-3 text-xs">{{ $entry->date->format('d.m.Y') }}</td>
                <td class="px-4 py-3">
                    @if ($entry->receipt)
                        <a href="{{ route($income ? 'admin.incomes.receipt' : 'admin.expenses.receipt', $entry) }}" target="_blank" class="text-xs font-semibold text-brand hover:underline">Bax</a>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $entry->amount, 2) }} ₼</td>
                <td class="px-4 py-3 text-xs text-muted">{{ $entry->note }}</td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $entry->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                        @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $entry->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                    </div>
                </td>
            </tr>
        @endforeach

        @if ($entries->hasPages())
            <x-slot:footer>{{ $entries->links() }}</x-slot:footer>
        @endif
    </x-admin.table>

    <x-admin.modal wire:model="showForm" :title="($form->id ? 'Redaktə: ' : 'Yeni ').($income ? 'gəlir' : 'xərc')" max-width="max-w-2xl">
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            @if ($form->id)
                <p class="rounded-xl bg-surface px-4 py-3 text-xs text-muted sm:col-span-2">Məbləğ, hesab və tərəf dəyişdirilmir. Səhvdirsə, qeydi silin (balans geri qaytarılır) və yenidən əlavə edin.</p>
            @else
                <x-admin.field label="Hesab başlığı" for="e-head" error="form.account_head_id" required>
                    <x-admin.select id="e-head" wire:model.live="form.account_head_id" placeholder="Seçin" :invalid="$errors->has('form.account_head_id')">
                        @foreach ($heads as $head)<option value="{{ $head->id }}">{{ $head->name }}</option>@endforeach
                    </x-admin.select>
                </x-admin.field>
            @endif
            <x-admin.field label="Başlıq" for="e-title" error="form.title">
                <x-admin.input id="e-title" wire:model="form.title" :invalid="$errors->has('form.title')" />
            </x-admin.field>

            @unless ($form->id)
                @if ($source === 'courier')
                    <x-admin.field label="Kuryer" for="e-courier" error="form.delivery_man_id" required>
                        <x-admin.select id="e-courier" wire:model.live="form.delivery_man_id" placeholder="Seçin" :invalid="$errors->has('form.delivery_man_id')">
                            @foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->user->name }}</option>@endforeach
                        </x-admin.select>
                    </x-admin.field>
                    <x-admin.field label="Hansı balansdan" for="e-pay" error="form.pay_type" required>
                        <x-admin.select id="e-pay" wire:model="form.pay_type" placeholder="Seçin" :invalid="$errors->has('form.pay_type')">
                            @foreach ($channels as $channel)
                                <option value="{{ $channel->value }}">{{ $channel->label() }}@if ($courierBalance) — {{ number_format((float) $courierBalance->{$channel->column()}, 2) }} ₼@endif</option>
                            @endforeach
                        </x-admin.select>
                    </x-admin.field>
                @elseif ($source === 'merchant')
                    <x-admin.field label="Partnyor" for="e-merchant" error="form.merchant_id" required>
                        <x-admin.select id="e-merchant" wire:model="form.merchant_id" placeholder="Seçin" :invalid="$errors->has('form.merchant_id')">
                            @foreach ($merchants as $m)<option value="{{ $m->id }}">{{ $m->business_name }}</option>@endforeach
                        </x-admin.select>
                    </x-admin.field>
                @else
                    @unless ($income)
                        <x-admin.field label="Kuryer" for="e-courier" error="form.delivery_man_id">
                            <x-admin.select id="e-courier" wire:model="form.delivery_man_id" placeholder="—" :invalid="$errors->has('form.delivery_man_id')">
                                @foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->user->name }}</option>@endforeach
                            </x-admin.select>
                        </x-admin.field>
                    @endunless
                    <x-admin.field label="İstifadəçi" for="e-user" error="form.user_id">
                        <x-admin.select id="e-user" wire:model="form.user_id" placeholder="—" :invalid="$errors->has('form.user_id')">
                            @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                        </x-admin.select>
                    </x-admin.field>
                @endif
                <x-admin.field label="Mərkəz" for="e-hub" error="form.hub_id">
                    <x-admin.select id="e-hub" wire:model="form.hub_id" placeholder="—" :invalid="$errors->has('form.hub_id')">
                        @foreach ($hubs as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach
                    </x-admin.select>
                </x-admin.field>
                <x-admin.field label="İzləmə kodu" for="e-track" error="form.tracking_id" hint="Paketə bağlamaq üçün (istəyə görə).">
                    <x-admin.input id="e-track" wire:model="form.tracking_id" class="font-mono" :invalid="$errors->has('form.tracking_id')" />
                </x-admin.field>
                <x-admin.field :label="$income ? 'Hesaba' : 'Hesabdan'" for="e-account" error="form.account_id" required>
                    <x-admin.select id="e-account" wire:model="form.account_id" placeholder="Seçin" :invalid="$errors->has('form.account_id')">
                        @foreach ($accounts->where('status', true) as $account)<option value="{{ $account->id }}">{{ $account->label() }}</option>@endforeach
                    </x-admin.select>
                </x-admin.field>
                <x-admin.field label="Məbləğ (₼)" for="e-amount" error="form.amount" required>
                    <x-admin.input id="e-amount" wire:model="form.amount" inputmode="decimal" :invalid="$errors->has('form.amount')" />
                </x-admin.field>
            @endunless

            <x-admin.field label="Tarix" for="e-date" error="form.date" required>
                <x-admin.input id="e-date" type="date" wire:model="form.date" :invalid="$errors->has('form.date')" />
            </x-admin.field>
            <x-admin.field label="Qaimə faylı" for="e-receipt" error="receipt" hint="PDF, JPG, PNG və ya WEBP, 5 MB-dək.">
                <input id="e-receipt" type="file" wire:model="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp"
                       class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-surface file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand">
            </x-admin.field>
            <x-admin.field label="Qeyd" for="e-note" error="form.note" class="sm:col-span-2">
                <x-admin.textarea id="e-note" wire:model="form.note" rows="2" :invalid="$errors->has('form.note')" />
            </x-admin.field>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save,receipt">Yadda saxla</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.confirm-delete />
</div>
