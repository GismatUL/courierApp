@php
    $money = fn ($v) => number_format((float) $v, 2, ',', ' ').' ₼';
    $baku = fn ($t) => $t?->timezone('Asia/Baku')->format('d.m.Y H:i');
    $status = $order->status;
@endphp
<div class="flex flex-col gap-5">
    <x-admin.page-header :description="'Müştəri: '.($order->client->name ? $order->client->name.' · ' : '').$order->client->phone.' · '.$baku($order->created_at)">
        <a href="{{ route('admin.website-orders.index') }}" wire:navigate class="text-sm font-semibold text-muted hover:text-ink">← Sifarişlər</a>
    </x-admin.page-header>

    <div class="grid gap-5 lg:grid-cols-3 lg:items-start">
        <div class="flex flex-col gap-5 lg:col-span-2">
            <section class="flex flex-col gap-4 rounded-2xl border border-line bg-white p-5">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="font-mono text-lg font-semibold">#{{ $order->tracking_id }}</h2>
                    <x-orders::status :status="$status" />
                    <span class="text-sm text-muted">{{ $order->vehicle->label() }} · {{ ['scheduled' => 'Planlı', 'exact' => 'Dəqiq vaxt'][$order->mode] ?? 'Sürətli' }} · {{ number_format((float) $order->distance_km, 1, ',', '') }} km · {{ (float) $order->weight }} kq</span>
                </div>
                <ol class="flex flex-col gap-3">
                    @foreach ($order->stops as $stop)
                        <li class="flex gap-3 rounded-xl bg-surface/60 p-3 text-sm">
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-semibold text-white">{{ chr(65 + $stop->position) }}</span>
                            <div class="flex flex-col gap-0.5">
                                <p class="font-semibold">{{ $stop->address }}</p>
                                @if ($stop->lat !== null && $stop->lng !== null)
                                    <a href="https://www.openstreetmap.org/?mlat={{ $stop->lat }}&mlon={{ $stop->lng }}#map=18/{{ $stop->lat }}/{{ $stop->lng }}" target="_blank" rel="noopener"
                                       class="text-xs text-brand hover:underline">Xəritədə bax ({{ number_format((float) $stop->lat, 5) }}, {{ number_format((float) $stop->lng, 5) }}) ↗</a>
                                @else
                                    <p class="text-xs text-amber-700">Koordinat yoxdur — qiymət təxmini məsafə ilə hesablanıb.</p>
                                @endif
                                <p class="text-muted">
                                    {{ $stop->kind === 'pickup' ? 'Götürülmə' : 'Çatdırılma' }}
                                    @if ($stop->time_window) · {{ $stop->time_window }} @endif
                                    @if ($stop->entrance) · {{ $stop->entrance }} @endif
                                </p>
                                @if ($stop->contact_name || $stop->contact_phone)
                                    <p>{{ $stop->contact_name }} @if ($stop->contact_phone)<a href="tel:{{ $stop->contact_phone }}" class="text-brand hover:underline">{{ $stop->contact_phone }}</a>@endif</p>
                                @endif
                                @if ((float) $stop->cash_amount > 0)
                                    <p class="font-semibold text-amber-700">{{ $stop->kind === 'pickup' ? 'Kuryer göndərənə ödəyir' : 'Alıcıdan toplanacaq' }}: {{ $money($stop->cash_amount) }}</p>
                                @endif
                                @if ($stop->contactless)<p class="font-semibold">Kontaktsız çatdırılma — qapıya qoyulsun</p>@endif
                                @if ($stop->note)<p class="text-muted">«{{ $stop->note }}»</p>@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
                @if ($order->contents || (float) $order->declared_value > 0)
                    <p class="text-sm text-muted">Bağlama: {{ $order->contents ?? '—' }} · Bəyan edilmiş dəyər {{ $money($order->declared_value) }}</p>
                @endif
                @if ($order->fragile || $order->oversize)
                    <p class="text-sm font-semibold text-amber-700">{{ collect([$order->fragile ? 'Ehtiyatla: kövrək' : null, $order->oversize ? 'İri ölçülü bağlama' : null])->filter()->implode(' · ') }}</p>
                @endif
            </section>

            <section class="flex flex-col gap-3 rounded-2xl border border-line bg-white p-5">
                <h2 class="text-base font-semibold">Tarixçə</h2>
                <ul class="flex flex-col gap-2 text-sm">
                    @foreach ($order->events as $event)
                        <li class="flex flex-wrap gap-x-3">
                            <span class="w-32 text-muted">{{ $baku($event->created_at) }}</span>
                            <span class="font-semibold">{{ $event->status->label() }}</span>
                            <span class="text-muted">
                                {{ ['client' => 'müştəri', 'staff' => 'əməkdaş', 'system' => 'sistem'][$event->actor_type] ?? $event->actor_type }}
                                @if ($event->status === \App\Modules\Orders\Enums\OrderStatus::Assigned && $event->courier) · {{ $event->courier->user?->name }} @endif
                                @if ($event->note) · «{{ $event->note }}» @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <div class="flex flex-col gap-5">
            <section class="flex flex-col gap-3 rounded-2xl border border-line bg-white p-5">
                <h2 class="text-base font-semibold">Qiymət</h2>
                @foreach ($order->price_lines as $line)
                    <div class="flex justify-between gap-3 text-sm"><span class="text-muted">{{ $line['label'] }}</span><span>{{ $money($line['amount']) }}</span></div>
                @endforeach
                <div class="flex justify-between gap-3 border-t border-line pt-2 font-semibold"><span>Cəmi</span><span>{{ $money($order->total) }}</span></div>
                <p class="text-xs text-muted">Ödəniş: {{ ['cash' => 'Nağd', 'card' => 'Bank kartı', 'balance' => 'Balans'][$order->payment_method] ?? $order->payment_method }} · {{ ['on_delivery' => 'çatdırılmada', 'pending' => 'gözlənilir', 'paid' => 'ödənilib', 'refunded' => 'balansa qaytarılıb'][$order->payment_status] ?? $order->payment_status }}{{ $order->promoCode ? ' · Promokod '.$order->promoCode->code : '' }}</p>
                @if ($order->payment_status === 'pending' && $order->status->isOpen())
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">Kartla ödəniş alınmayıb — kuryer ödənişdən sonra təyin edilir.</p>
                @endif
            </section>

            <section class="flex flex-col gap-3 rounded-2xl border border-line bg-white p-5">
                <h2 class="text-base font-semibold">Kuryer</h2>
                @if ($order->courier)
                    <p class="text-sm"><span class="font-semibold">{{ $order->courier->user?->name }}</span> · {{ $order->courier->car_type?->label() }}
                        @if ($order->courier->user?->mobile) · <a href="tel:{{ $order->courier->user->mobile }}" class="text-brand hover:underline">{{ $order->courier->user->mobile }}</a>@endif
                    </p>
                @elseif ($status->isOpen())
                    <p class="text-sm text-muted">Hələ təyin edilməyib.</p>
                @endif

                @if ($this->can('dispatch'))
                    @if ($status === \App\Modules\Orders\Enums\OrderStatus::Searching)
                        <form wire:submit="assign" class="flex flex-col gap-3">
                            <x-admin.field label="Kuryer" for="assign-courier" error="courierId" required>
                                <x-admin.select id="assign-courier" wire:model="courierId" placeholder="Seçin" :invalid="$errors->has('courierId')">
                                    @foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->user?->name }} · {{ $c->car_type?->label() }}</option>@endforeach
                                </x-admin.select>
                            </x-admin.field>
                            <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="assign">Təyin et</x-admin.button>
                        </form>
                    @elseif ($status === \App\Modules\Orders\Enums\OrderStatus::Assigned)
                        <x-admin.button wire:click="pickUp" wire:confirm="Bağlama kuryerə verildi?">Bağlamanı götürdü</x-admin.button>
                        <x-admin.button variant="secondary" wire:click="unassign" wire:confirm="Kuryer götürülsün və sifariş növbəyə qaytarılsın?">Kuryeri götür</x-admin.button>
                    @elseif ($status === \App\Modules\Orders\Enums\OrderStatus::PickedUp)
                        <form wire:submit="deliver" class="flex flex-col gap-3">
                            <x-admin.field label="Təhvil alan" for="received-by" error="receivedBy">
                                <x-admin.input id="received-by" wire:model="receivedBy" maxlength="100" :invalid="$errors->has('receivedBy')" />
                            </x-admin.field>
                            <x-admin.field label="Təhvil fotosu" for="proof-photo" error="proof" hint="JPG, PNG, WEBP · 5 MB">
                                <input id="proof-photo" type="file" wire:model="proof" accept=".jpg,.jpeg,.png,.webp"
                                       class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-surface file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand">
                            </x-admin.field>
                            <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="deliver,proof" wire:confirm="Sifariş çatdırıldı?">Çatdırıldı</x-admin.button>
                        </form>
                    @endif
                @endif
                @error('status')<p class="text-sm font-semibold text-brand">{{ $message }}</p>@enderror
            </section>

            @if ($status->isOpen() && $this->can('cancel'))
                <section class="flex flex-col gap-3 rounded-2xl border border-line bg-white p-5">
                    @if ($showCancel)
                        <form wire:submit="cancel" class="flex flex-col gap-3">
                            <x-admin.field label="Ləğv səbəbi (müştəri görür)" for="cancel-note" error="note" required>
                                <x-admin.textarea id="cancel-note" wire:model="note" :invalid="$errors->has('note')" />
                            </x-admin.field>
                            <div class="flex gap-2">
                                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="cancel">Ləğv et</x-admin.button>
                                <x-admin.button variant="secondary" wire:click="$set('showCancel', false)">İmtina</x-admin.button>
                            </div>
                        </form>
                    @else
                        <x-admin.button variant="ghost" wire:click="$set('showCancel', true)">Sifarişi ləğv et…</x-admin.button>
                    @endif
                </section>
            @endif

            @if ($status === \App\Modules\Orders\Enums\OrderStatus::Delivered)
                <section class="flex flex-col gap-3 rounded-2xl border border-line bg-white p-5">
                    <h2 class="text-base font-semibold">Təhvil</h2>
                    <p class="text-sm">{{ $baku($order->delivered_at) }}{{ $order->received_by ? ' · '.$order->received_by : '' }}</p>
                    @if ($order->proof_photo_path)
                        <a href="{{ route('admin.website-orders.proof', $order) }}" target="_blank" class="text-sm font-medium text-brand hover:underline">Təhvil fotosunu aç</a>
                    @else
                        <p class="text-sm text-muted">Foto yoxdur.</p>
                    @endif
                    <h2 class="pt-2 text-base font-semibold">Müştəri qiyməti</h2>
                    @if ($order->rating)
                        <p class="text-sm"><span class="font-semibold text-amber-700">{{ str_repeat('★', $order->rating->stars) }}{{ str_repeat('☆', 5 - $order->rating->stars) }}</span> {{ $order->rating->stars }}/5</p>
                        @if ($order->rating->comment)<p class="text-sm text-muted">«{{ $order->rating->comment }}»</p>@endif
                    @else
                        <p class="text-sm text-muted">Hələ qiymətləndirilməyib.</p>
                    @endif
                </section>
            @endif

            @if ($status === \App\Modules\Orders\Enums\OrderStatus::Cancelled)
                <p class="rounded-2xl bg-surface p-4 text-sm text-muted">Ləğv edildi ({{ $order->cancelled_by === 'client' ? 'müştəri' : 'əməkdaş' }}, {{ $baku($order->cancelled_at) }}){{ $order->cancel_reason ? ': «'.$order->cancel_reason.'»' : '' }}</p>
            @endif
        </div>
    </div>
</div>
