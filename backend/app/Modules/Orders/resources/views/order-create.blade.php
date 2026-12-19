@assets
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        /** Alpine data: a pin on an OSM map; a click or drag sends the point to $wire.setPin(index, lat, lng). */
        window.kuryerPinMap = function (index, lat, lng) {
            return {
                map: null,
                marker: null,
                open: false,
                toggle() {
                    this.open = !this.open;
                    if (this.open) this.$nextTick(() => this.init_());
                },
                init_() {
                    if (this.map) { this.map.invalidateSize(); return; }
                    const start = lat !== null ? [lat, lng] : [40.4093, 49.8671];
                    this.map = L.map(this.$refs.map).setView(start, lat !== null ? 17 : 12);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                    }).addTo(this.map);
                    const place = (ll) => {
                        if (!this.marker) {
                            this.marker = L.marker(ll, { draggable: true }).addTo(this.map);
                            this.marker.on('dragend', () => place(this.marker.getLatLng()));
                        }
                        this.marker.setLatLng(ll);
                        this.$wire.setPin(index, ll.lat, ll.lng);
                    };
                    if (lat !== null) {
                        this.marker = L.marker(start, { draggable: true }).addTo(this.map);
                        this.marker.on('dragend', () => place(this.marker.getLatLng()));
                    }
                    this.map.on('click', (e) => place(e.latlng));
                },
            };
        };
    </script>
@endassets

<form wire:submit="save" class="grid items-start gap-5 xl:grid-cols-[1fr_340px]">
    <div class="flex flex-col gap-5">
        @if ($errors->any())
            <p role="alert" class="rounded-[10px] border border-brand/30 bg-brand-surface px-3 py-2.5 text-sm font-medium text-brand">Yadda saxlanılmadı: {{ $errors->first() }}</p>
        @endif

        {{-- Client --}}
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 md:grid-cols-2">
            <h2 class="text-base font-semibold md:col-span-2">Müştəri</h2>
            <x-admin.field label="Telefon" for="o-phone" error="clientPhone" required>
                <x-admin.input id="o-phone" type="tel" wire:model.live.debounce.400ms="clientPhone" placeholder="+994 50 123 45 67" :invalid="$errors->has('clientPhone')" />
            </x-admin.field>
            <x-admin.field label="Ad" for="o-name" error="clientName">
                <x-admin.input id="o-name" wire:model="clientName" maxlength="100" placeholder="{{ $client?->name ?? 'Rəşad Əliyev' }}" :disabled="(bool) $client" />
            </x-admin.field>
            @if ($phoneComplete)
                <p class="text-sm md:col-span-2 {{ $client && ! $client->status ? 'text-brand' : 'text-muted' }}">
                    @if (! $client)
                        Bu nömrə ilə hesab yoxdur — sifarişlə birlikdə yeni fərdi hesab yaradılacaq (müştəri saytda SMS kodu ilə daxil ola bilər).
                    @elseif (! $client->status)
                        Bu müştərinin hesabı deaktivdir.
                    @else
                        Mövcud müştəri: <span class="font-semibold text-ink">{{ $client->name ?? $client->phone }}</span> · balans {{ number_format((float) $client->balance, 2, ',', ' ') }} ₼
                    @endif
                </p>
            @endif
        </section>

        {{-- Vehicle and timing --}}
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 md:grid-cols-3">
            <h2 class="text-base font-semibold md:col-span-3">Nəqliyyat və vaxt</h2>
            <x-admin.field label="Nəqliyyat" for="o-vehicle" error="vehicle" required>
                <x-admin.select id="o-vehicle" wire:model.live="vehicle">
                    @foreach ($vehicles as $v)<option value="{{ $v->value }}">{{ $v->label() }}</option>@endforeach
                </x-admin.select>
            </x-admin.field>
            <x-admin.field label="Rejim" for="o-mode" error="mode" required>
                <x-admin.select id="o-mode" wire:model.live="mode">
                    <option value="fast">Sürətli</option>
                    <option value="exact">Dəqiq vaxt</option>
                    <option value="scheduled">Planlı</option>
                </x-admin.select>
            </x-admin.field>
            <x-admin.field label="Çəki (kq)" for="o-weight" error="weight" required>
                <x-admin.input id="o-weight" inputmode="decimal" wire:model.live.debounce.400ms="weight" :invalid="$errors->has('weight')" />
            </x-admin.field>
        </section>

        {{-- Route --}}
        @foreach ($stops as $i => $stop)
            <section wire:key="stop-{{ $i }}" class="grid gap-4 rounded-2xl border border-line bg-white p-6 md:grid-cols-2">
                <div class="flex items-center gap-3 md:col-span-2">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand text-xs font-semibold text-white">{{ chr(65 + $i) }}</span>
                    <h2 class="flex-1 text-base font-semibold">{{ $i === 0 ? 'Götürülmə nöqtəsi' : 'Çatdırılma nöqtəsi' }}</h2>
                    @if ($i > 0 && count($stops) > 2)
                        <x-admin.button variant="ghost" size="sm" type="button" wire:click="removeStop({{ $i }})">Sil</x-admin.button>
                    @endif
                </div>

                <div class="relative md:col-span-2" x-data="kuryerPinMap({{ $i }}, @js($stop['lat']), @js($stop['lng']))">
                    <x-admin.field label="Ünvan (küçə və ev nömrəsi)" for="o-addr-{{ $i }}" error="stops.{{ $i }}.address" required>
                        <div class="flex gap-2">
                            <x-admin.input id="o-addr-{{ $i }}" wire:model.live.debounce.400ms="stops.{{ $i }}.address" autocomplete="off" placeholder="Səttar Bəhlulzadə küçəsi 59" :invalid="$errors->has('stops.'.$i.'.address')" />
                            <x-admin.button variant="secondary" type="button" @click="toggle()">Xəritədə seç</x-admin.button>
                        </div>
                    </x-admin.field>
                    @if (! empty($suggestions[$i]))
                        <ul class="absolute inset-x-0 z-20 mt-1 max-h-72 overflow-auto rounded-xl border border-line bg-white py-1 shadow-lg">
                            @foreach ($suggestions[$i] as $k => $s)
                                <li><button type="button" wire:click="choose({{ $i }}, {{ $k }})" class="flex w-full flex-col px-3 py-2 text-left hover:bg-surface">
                                    <span class="text-sm font-semibold">{{ $s['title'] }} @if ($s['approximate'])<span class="text-xs font-normal text-amber-700">· ev nömrəsi xəritədə yoxdur</span>@endif</span>
                                    @if ($s['subtitle'])<span class="text-xs text-muted">{{ $s['subtitle'] }}</span>@endif
                                </button></li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="mt-1 text-xs {{ $stop['approximate'] ? 'text-amber-700' : 'text-muted' }}">
                        @if ($stop['lat'] !== null)
                            @if ($stop['approximate'])
                                Bu ev nömrəsi xəritədə yoxdur — nöqtə küçə üzrə təxminidir. «Xəritədə seç» ilə binanı göstərin.
                            @else
                                Nöqtə: {{ number_format((float) $stop['lat'], 5) }}, {{ number_format((float) $stop['lng'], 5) }}
                            @endif
                        @elseif (trim($stop['address']) !== '')
                            Siyahıdan seçin və ya xəritədə göstərin — əks halda ünvan mətnə görə axtarılacaq.
                        @endif
                    </p>
                    <div x-show="open" x-cloak class="mt-2" wire:ignore>
                        <div x-ref="map" class="h-72 w-full rounded-xl border border-line"></div>
                        <p class="mt-1 text-xs text-muted">Xəritəyə toxunun və ya nişanı sürüşdürün. Ünvan mətni yazdığınız kimi qalır, qiymət bu nöqtəyə görə hesablanır.</p>
                    </div>
                </div>

                <x-admin.field label="Gün və vaxt aralığı" for="o-time-{{ $i }}" error="stops.{{ $i }}.time_window" :required="$i === 0 && $mode === 'exact'">
                    <x-admin.input id="o-time-{{ $i }}" wire:model="stops.{{ $i }}.time_window" maxlength="60" placeholder="Bu gün, 15:00–15:30" />
                </x-admin.field>
                <x-admin.field label="Əlaqədar şəxs" for="o-cname-{{ $i }}" error="stops.{{ $i }}.contact_name">
                    <x-admin.input id="o-cname-{{ $i }}" wire:model="stops.{{ $i }}.contact_name" maxlength="100" />
                </x-admin.field>
                <x-admin.field label="Telefon" for="o-cphone-{{ $i }}" error="stops.{{ $i }}.contact_phone" :required="$i > 0">
                    <x-admin.input id="o-cphone-{{ $i }}" type="tel" wire:model="stops.{{ $i }}.contact_phone" placeholder="+994 55 765 43 21" :invalid="$errors->has('stops.'.$i.'.contact_phone')" />
                </x-admin.field>
                <x-admin.field label="Giriş, mərtəbə, mənzil" for="o-entr-{{ $i }}" error="stops.{{ $i }}.entrance">
                    <x-admin.input id="o-entr-{{ $i }}" wire:model="stops.{{ $i }}.entrance" maxlength="100" />
                </x-admin.field>
                <x-admin.field label="{{ $i === 0 ? 'Kuryer göndərənə ödəyir, ₼' : 'Alıcıdan toplanacaq, ₼' }}" for="o-cash-{{ $i }}" error="stops.{{ $i }}.cash_amount">
                    <x-admin.input id="o-cash-{{ $i }}" inputmode="decimal" wire:model="stops.{{ $i }}.cash_amount" placeholder="0,00" />
                </x-admin.field>
                <x-admin.field label="Kuryer üçün qeyd" for="o-note-{{ $i }}" error="stops.{{ $i }}.note">
                    <x-admin.input id="o-note-{{ $i }}" wire:model="stops.{{ $i }}.note" maxlength="500" />
                </x-admin.field>
            </section>
        @endforeach
        @if (count($stops) < 10)
            <div><x-admin.button variant="secondary" type="button" wire:click="addStop"><x-admin.icon name="plus" class="size-4" /> Çatdırılma ünvanı əlavə et</x-admin.button></div>
        @endif

        {{-- Parcel and extras --}}
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 md:grid-cols-2">
            <h2 class="text-base font-semibold md:col-span-2">Bağlama və əlavə xidmətlər</h2>
            <x-admin.field label="Nə göndərilir" for="o-contents" error="contents">
                <x-admin.input id="o-contents" wire:model="contents" maxlength="200" placeholder="Sənədlər" />
            </x-admin.field>
            <x-admin.field label="Bəyan edilmiş dəyər, ₼" for="o-declared" error="declaredValue">
                <x-admin.input id="o-declared" inputmode="decimal" wire:model.live.debounce.400ms="declaredValue" placeholder="100" />
            </x-admin.field>
            <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm md:col-span-2">
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="fragile" class="size-4 accent-brand"> Kövrək</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="oversize" class="size-4 accent-brand"> İri ölçülü</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model.live="doorToDoor" class="size-4 accent-brand"> Qapıdan qapıya</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model.live="thermalBag" class="size-4 accent-brand"> Termoçanta</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model.live="sms" class="size-4 accent-brand"> Alıcıya SMS</label>
                @if (in_array($vehicle, ['car', 'truck'], true))
                    <label class="flex items-center gap-2">Yükdaşıyan
                        <select wire:model.live="loaders" class="rounded-lg border border-line px-2 py-1">@for ($n = 0; $n <= 4; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select>
                    </label>
                @endif
            </div>
            @error('loaders')<p class="text-sm text-brand md:col-span-2">{{ $message }}</p>@enderror
        </section>
    </div>

    {{-- Summary --}}
    <aside class="flex flex-col gap-4 rounded-2xl border border-line bg-white p-6 xl:sticky xl:top-6">
        <h2 class="text-base font-semibold">Qiymət</h2>
        @if ($quote)
            <dl class="flex flex-col gap-2 text-sm">
                @if ($quote['zone'])<div class="text-xs text-muted">Zona: {{ $quote['zone']['name'] }} · {{ number_format($quote['distance_km'], 1, ',', ' ') }} km</div>@endif
                @foreach ($quote['lines'] as $line)
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ $line['label'] }}</dt><dd class="whitespace-nowrap">{{ number_format((float) $line['amount'], 2, ',', ' ') }} ₼</dd></div>
                @endforeach
                <div class="flex justify-between gap-3 border-t border-line pt-2 text-base font-semibold"><dt>Cəmi</dt><dd>{{ number_format((float) $quote['total'], 2, ',', ' ') }} ₼</dd></div>
            </dl>
        @elseif ($quoteError)
            <p class="text-sm text-brand">{{ $quoteError }}</p>
        @else
            <p class="text-sm text-muted">Ünvanları daxil edin — qiymət saytdakı kimi hesablanacaq.</p>
        @endif

        <x-admin.field label="Ödəniş" for="o-pay" error="paymentMethod" required>
            <x-admin.select id="o-pay" wire:model="paymentMethod">
                <option value="cash">Nağd (çatdırılmada)</option>
                <option value="balance">Müştərinin balansından</option>
            </x-admin.select>
        </x-admin.field>

        <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Sifarişi yarat</x-admin.button>
        <a href="{{ route('admin.website-orders.index') }}" wire:navigate class="text-center text-sm text-muted hover:underline">İmtina</a>
    </aside>
</form>
