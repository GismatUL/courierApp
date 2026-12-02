<div class="flex flex-col gap-5">
    <x-admin.page-header description="Ay üzrə hesablanmış maaşlar. Avtomatik: kuryerlər üçün maaş + bonus, işçilər üçün istifadəçi kartındakı maaş.">
        @if ($this->can('create'))
            <x-admin.button variant="secondary" wire:click="create"><x-admin.icon name="plus" class="size-4" /> Əl ilə</x-admin.button>
            <x-admin.button wire:click="openAuto">Avtomatik yarat</x-admin.button>
        @endif
    </x-admin.page-header>

    <x-admin.filters>
        <x-admin.field label="İstifadəçi" for="f-user" class="w-full sm:w-56">
            <x-admin.select id="f-user" wire:model.live="userId" placeholder="Hamısı">
                @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </x-admin.select>
        </x-admin.field>
        <x-admin.field label="Ay" for="f-month" class="w-full sm:w-44"><x-admin.input id="f-month" type="month" wire:model.live="month" /></x-admin.field>
    </x-admin.filters>

    <x-admin.table :empty="$generates->isEmpty()">
        <x-slot:head>
            <th class="px-4 py-3">#</th>
            <th class="px-4 py-3">İstifadəçi</th>
            <th class="px-4 py-3">Ay</th>
            <th class="px-4 py-3">Məbləğ</th>
            <th class="px-4 py-3 text-right">Ödənilib</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3">Qeyd</th>
            <th class="px-4 py-3 text-right">Əməliyyat</th>
        </x-slot:head>

        @foreach ($generates as $g)
            <tr wire:key="sg-{{ $g->id }}" class="hover:bg-surface/50">
                <td class="px-4 py-3 text-muted">{{ $g->id }}</td>
                <td class="px-4 py-3 font-semibold">{{ $g->user->name }}</td>
                <td class="px-4 py-3">{{ $g->month->format('m.Y') }}</td>
                <td class="px-4 py-3">
                    <b>{{ number_format((float) $g->amount, 2) }} ₼</b>
                    <p class="text-xs text-muted">Maaş: {{ number_format((float) $g->salary, 2) }}, Bonus: {{ number_format((float) $g->bonus, 2) }}</p>
                </td>
                <td class="px-4 py-3 text-right">{{ number_format((float) $g->payments_sum_amount, 2) }} ₼</td>
                <td class="px-4 py-3">
                    <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-green-50 text-green-700' => $g->status === 'paid', 'bg-amber-50 text-amber-700' => $g->status !== 'paid'])>{{ \App\Modules\Payroll\Models\SalaryGenerate::STATUSES[$g->status] }}</span>
                </td>
                <td class="px-4 py-3 text-xs text-muted">{{ $g->note }}</td>
                <td class="px-4 py-3">
                    @if ((float) $g->payments_sum_amount == 0)
                        <div class="flex justify-end gap-1">
                            @if ($this->can('update'))<x-admin.button variant="ghost" size="sm" wire:click="edit({{ $g->id }})" aria-label="Redaktə et"><x-admin.icon name="pencil" class="size-4" /></x-admin.button>@endif
                            @if ($this->can('delete'))<x-admin.button variant="ghost" size="sm" wire:click="confirmDelete({{ $g->id }})" aria-label="Sil"><x-admin.icon name="trash-2" class="size-4" /></x-admin.button>@endif
                        </div>
                    @endif
                </td>
            </tr>
        @endforeach

        @if ($generates->hasPages())
            <x-slot:footer>{{ $generates->links() }}</x-slot:footer>
        @endif
    </x-admin.table>

    <x-admin.modal wire:model="showAuto" title="Avtomatik maaş yarat">
        <form wire:submit="autoGenerate" class="flex flex-col gap-4">
            <x-admin.field label="Ay" for="auto-month" error="autoMonth" required hint="Həmin ay üçün maaşı artıq olan istifadəçilər buraxılır.">
                <x-admin.input id="auto-month" type="month" wire:model="autoMonth" :invalid="$errors->has('autoMonth')" />
            </x-admin.field>
            <div class="flex justify-end gap-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="autoGenerate">Yarat</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.modal wire:model="showForm" :title="$editingId ? 'Maaşı redaktə et' : 'Maaş (əl ilə)'">
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            <x-admin.field label="İstifadəçi" for="sg-user" error="formUserId" required class="sm:col-span-2">
                <x-admin.select id="sg-user" wire:model="formUserId" placeholder="Seçin" :invalid="$errors->has('formUserId')">
                    @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            <x-admin.field label="Ay" for="sg-month" error="formMonth" required>
                <x-admin.input id="sg-month" type="month" wire:model="formMonth" :invalid="$errors->has('formMonth')" />
            </x-admin.field>
            <x-admin.field label="Məbləğ (₼)" for="sg-amount" error="formAmount" required>
                <x-admin.input id="sg-amount" wire:model="formAmount" inputmode="decimal" :invalid="$errors->has('formAmount')" />
            </x-admin.field>
            <x-admin.field label="Qeyd" for="sg-note" error="formNote" class="sm:col-span-2">
                <x-admin.textarea id="sg-note" wire:model="formNote" rows="2" />
            </x-admin.field>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <x-admin.button variant="secondary" @click="show = false">İmtina</x-admin.button>
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <x-admin.confirm-delete />
</div>
