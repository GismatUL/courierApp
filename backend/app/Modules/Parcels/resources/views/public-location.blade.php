<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Ünvanınızı qeyd edin · Kuryer.net</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body class="min-h-screen bg-surface font-sans text-ink antialiased">
    <main class="mx-auto flex max-w-2xl flex-col gap-4 px-4 py-6">
        <img src="{{ asset('logo.png') }}" alt="Kuryer.net" width="118" height="38" class="h-[38px] w-auto self-start">

        <section class="rounded-2xl border border-line bg-white p-5">
            <p class="text-sm">
                Hörmətli müştəri, <strong>{{ $parcel->merchant->business_name }}</strong> sifarişinizin Kuryer.net tərəfindən sürətli çatdırılması
                üçün aşağıdakı xəritədə ünvanınızı düzgün qeyd edin.
            </p>
            <p class="mt-1 font-mono text-xs text-muted">{{ $parcel->tracking_id }} · {{ $parcel->invoice_no }}</p>
        </section>

        @if ($saved)
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                Təşəkkür edirik! Ünvanınız yadda saxlanıldı. Kuryer bu nöqtəyə gələcək.
            </p>
        @endif

        @if ($closed)
            <p class="rounded-xl border border-line bg-white px-4 py-3 text-sm">Bu sifariş artıq tamamlanıb, ünvanı dəyişmək mümkün deyil.</p>
        @else
            <form method="POST" action="{{ request()->fullUrl() }}" class="flex flex-col gap-4 rounded-2xl border border-line bg-white p-5"
                  onsubmit="if (! document.getElementById('lat').value) { event.preventDefault(); alert('Xəritədə ünvanınızı qeyd edin.'); }">
                @csrf
                <input type="hidden" name="lat" id="lat" value="{{ old('lat', $parcel->map_status === 1 ? $parcel->latitude : '') }}">
                <input type="hidden" name="long" id="long" value="{{ old('long', $parcel->map_status === 1 ? $parcel->longitude : '') }}">

                <div>
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="text-sm font-medium">Xəritədə nöqtəni seçin</span>
                        <button type="button" id="locate" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:bg-surface">Mənim yerim</button>
                    </div>
                    <div id="map" class="h-[360px] w-full rounded-xl border border-line" role="application" aria-label="Ünvan xəritəsi"></div>
                    <p class="mt-1 text-xs text-muted">Xəritəyə toxunun və ya nişanı sürüşdürün.</p>
                    @error('lat')<p class="mt-1 text-xs text-brand">{{ $message }}</p>@enderror
                </div>

                <label class="flex flex-col gap-1.5 text-sm font-medium">
                    Ünvan
                    <input name="address" required maxlength="500" value="{{ old('address', $parcel->customer_address) }}"
                           class="rounded-xl border border-line px-3.5 py-2.5 font-normal outline-none focus:border-brand">
                    @error('address')<span class="text-xs text-brand">{{ $message }}</span>@enderror
                </label>

                <label class="flex flex-col gap-1.5 text-sm font-medium">
                    Qeyd
                    <textarea name="customer_note" rows="3" maxlength="1000" placeholder="Məs.: bina 2, giriş arxadan, 5-ci mərtəbə"
                              class="rounded-xl border border-line px-3.5 py-2.5 font-normal outline-none focus:border-brand">{{ old('customer_note', $parcel->customer_note) }}</textarea>
                </label>

                <button type="submit" class="rounded-xl bg-brand px-4 py-3 text-sm font-semibold text-white hover:bg-brand-hover">Saxla</button>
            </form>
        @endif
    </main>

    @unless ($closed)
        <script>
            (function () {
                const lat = document.getElementById('lat');
                const lng = document.getElementById('long');
                const start = lat.value ? [parseFloat(lat.value), parseFloat(lng.value)] : [{{ (float) $parcel->latitude ?: 40.4093 }}, {{ (float) $parcel->longitude ?: 49.8671 }}];
                const map = L.map('map').setView(start, lat.value ? 17 : 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
                let marker = null;
                const place = (latlng) => {
                    if (!marker) {
                        marker = L.marker(latlng, { draggable: true }).addTo(map);
                        marker.on('dragend', () => place(marker.getLatLng()));
                    }
                    marker.setLatLng(latlng);
                    lat.value = latlng.lat.toFixed(7);
                    lng.value = latlng.lng.toFixed(7);
                };
                if (lat.value) place(L.latLng(start));
                map.on('click', (e) => place(e.latlng));
                document.getElementById('locate').addEventListener('click', () => {
                    if (!navigator.geolocation) return alert('Brauzeriniz yer təyinini dəstəkləmir.');
                    navigator.geolocation.getCurrentPosition(
                        (p) => { const ll = L.latLng(p.coords.latitude, p.coords.longitude); place(ll); map.setView(ll, 17); },
                        () => alert('Yerinizi təyin etmək mümkün olmadı. Xəritədə özünüz seçin.'),
                        { enableHighAccuracy: true, timeout: 10000 },
                    );
                });
            })();
        </script>
    @endunless
</body>
</html>
