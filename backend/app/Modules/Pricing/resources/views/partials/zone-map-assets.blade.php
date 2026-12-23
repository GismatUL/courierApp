{{-- Leaflet + Geoman (polygon drawing) on OpenStreetMap tiles; no API key needed. Include inside @assets. --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.min.js"></script>
<style>
    .kz-pin { display: grid; place-items: center; border-radius: 9999px; border: 2px solid #2563EB; background: #fff; color: #2563EB; font: 700 12px/1 system-ui, sans-serif; box-shadow: 0 1px 4px rgb(0 0 0 / .35); cursor: grab; }
    .kz-pin:active { cursor: grabbing; }
    .kz-pin-linked { background: #2563EB; color: #fff; }
    .kz-pin-first { box-shadow: 0 0 0 4px rgb(37 99 235 / .3); }
    .kz-pinning, .kz-pinning .leaflet-interactive:not(.kz-pin) { cursor: crosshair; }
</style>
<script>
    /**
     * Alpine data for a price-zone map.
     * cfg: { area: GeoJSON string|'' (the zone being edited), others: [{name, color, level, geojson}], color, editable }
     * Two ways to draw: drop pins and connect them (startPins), or Geoman's toolbar.
     * When editable, the drawn shapes are written to $wire.area as a FeatureCollection (saved with the form).
     */
    window.kuryerZoneMap = function (cfg) {
        const BAKU = [40.4093, 49.8671];
        const polygonsOnly = (feature) => /Polygon$/.test(feature?.geometry?.type || feature?.type || '');

        // Kept out of the Alpine data on purpose: Alpine wraps its data in reactive proxies, and Leaflet/Geoman
        // compare objects by identity, so with a proxied map tools never switch off and their pins stay behind.
        let map = null;
        let group = null;
        let pins = []; // dropped pins (L.Marker), in the order they were placed
        let chain = []; // the connected ones, in the order they were connected
        let line = null; // preview of the connection

        return {
            pinning: false,
            pinCount: 0,
            linkedCount: 0,
            pinError: '',
            importText: '',
            importError: '',

            init() {
                // Wheel zoom only after the map is clicked, so scrolling the page over the map scrolls the page.
                // Going "back" with wire:navigate restores the page with the old map's markup still inside.
                this.$refs.map.replaceChildren();
                map = L.map(this.$refs.map, { zoomControl: true, scrollWheelZoom: false }).setView(BAKU, 11);
                map.on('click focus', () => map.scrollWheelZoom.enable());
                map.on('mouseout blur', () => map.scrollWheelZoom.disable());
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                }).addTo(map);

                const all = L.latLngBounds([]);

                (cfg.others || []).forEach((zone) => {
                    if (!zone.geojson) return;
                    const layer = L.geoJSON(JSON.parse(zone.geojson), {
                        pmIgnore: true,
                        style: {
                            color: zone.color, weight: cfg.editable ? 1 : 2,
                            fillOpacity: cfg.editable ? 0.08 : 0.25, dashArray: cfg.editable ? '4 4' : null,
                            opacity: zone.status === false ? 0.4 : 1,
                        },
                    }).bindTooltip(`${zone.name} · səviyyə ${zone.level}`, { sticky: true }).addTo(map);
                    if (cfg.editable) layer.bringToBack();
                    all.extend(layer.getBounds());
                });

                group = L.featureGroup().addTo(map);
                this.load(cfg.area);

                if (group.getLayers().length) {
                    map.fitBounds(group.getBounds(), { padding: [24, 24] });
                } else if (all.isValid()) {
                    map.fitBounds(all, { padding: [24, 24] });
                }

                if (cfg.editable) this.enableDrawing();

                // The map may be laid out after Alpine starts (wire:navigate, sidebar animation).
                setTimeout(() => map?.invalidateSize(), 150);
            },

            destroy() {
                map?.remove();
                map = null;
            },

            style() {
                return { color: cfg.color || '#2563EB', weight: 2, fillOpacity: 0.25 };
            },

            /** Replaces the editable shapes with a GeoJSON string. */
            load(geojson) {
                const editing = cfg.editable && map.pm.globalEditModeEnabled();
                if (editing) map.pm.disableGlobalEditMode();
                group.clearLayers();
                if (!geojson) return;
                this.addGeoJson(JSON.parse(geojson));
                if (editing) map.pm.enableGlobalEditMode();
            },

            addGeoJson(data) {
                L.geoJSON(data, { filter: polygonsOnly, style: this.style() }).eachLayer((layer) => {
                    group.addLayer(layer);
                    this.watch(layer);
                });
            },

            enableDrawing() {
                map.pm.addControls({
                    position: 'topleft',
                    drawMarker: false, drawCircleMarker: false, drawPolyline: false, drawCircle: false, drawText: false,
                    drawRectangle: true, drawPolygon: true, editMode: true, dragMode: true, cutPolygon: true,
                    removalMode: true, rotateMode: false,
                });
                map.pm.setGlobalOptions({ layerGroup: group, pathOptions: this.style(), snappable: true, snapDistance: 15 });

                map.on('click', (e) => { if (this.pinning) this.addPin(e.latlng); });
                map.on('pm:create', (e) => { group.addLayer(e.layer); this.watch(e.layer); this.sync(); });
                map.on('pm:remove', (e) => { group.removeLayer(e.layer); this.sync(); });
                map.on('pm:cut', (e) => {
                    group.removeLayer(e.originalLayer);
                    if (e.layer) { group.addLayer(e.layer); this.watch(e.layer); }
                    this.sync();
                });
            },

            /** Pin mode: click = new pin, drag = move it, click pins one after another = connect them. */
            startPins() {
                map.pm.disableDraw();
                map.pm.disableGlobalEditMode();
                map.pm.disableGlobalDragMode();
                map.pm.disableGlobalRemovalMode();
                map.pm.disableGlobalCutMode();
                if (map.pm.controlsVisible()) map.pm.toggleControls();
                map.doubleClickZoom.disable(); // two quick pins are not a zoom
                map.getContainer().classList.add('kz-pinning');
                line = L.polyline([], { color: '#2563EB', weight: 3, dashArray: '6 6', interactive: false, pmIgnore: true }).addTo(map);
                this.pinning = true;
                this.drawPins();
            },

            stopPins() {
                pins.forEach((pin) => pin.remove());
                line?.remove();
                pins = [];
                chain = [];
                line = null;
                this.pinning = false;
                this.pinCount = 0;
                this.linkedCount = 0;
                this.pinError = '';
                map.getContainer().classList.remove('kz-pinning');
                map.doubleClickZoom.enable();
                if (!map.pm.controlsVisible()) map.pm.toggleControls();
            },

            addPin(latlng) {
                const pin = L.marker(latlng, { draggable: true, autoPan: true, pmIgnore: true, snapIgnore: true });
                pin.on('drag', () => this.drawLine());
                pin.on('dragend', () => { this.pinError = ''; });
                pin.on('click', () => this.linkPin(pin));
                pins.push(pin);
                this.pinError = '';
                this.drawPins();
                pin.addTo(map);
            },

            linkPin(pin) {
                this.pinError = '';
                if (pin === chain[0] && chain.length >= 3) return this.finishPins(chain);
                if (pin === chain.at(-1)) chain.pop(); // clicking the last one again disconnects it
                else if (!chain.includes(pin)) chain.push(pin);
                this.drawPins();
            },

            /** Connects every pin: the ones already connected first, then the rest in the order they were placed. */
            connectPins() {
                this.finishPins([...chain, ...pins.filter((pin) => !chain.includes(pin))]);
            },

            undoPin() {
                const pin = pins.pop();
                if (!pin) return;
                pin.remove();
                chain = chain.filter((other) => other !== pin);
                this.pinError = '';
                this.drawPins();
            },

            finishPins(order) {
                if (order.length < 3) return;
                const layer = L.polygon(order.map((pin) => pin.getLatLng()), this.style()).addTo(group);
                if (layer.pm.hasSelfIntersection()) {
                    group.removeLayer(layer);
                    this.pinError = 'Bu ardıcıllıqla xətlər bir-birini kəsir. Nöqtələri kənar boyunca növbə ilə klikləyin və ya yerini dəyişin.';
                    return;
                }
                this.watch(layer);
                this.sync();

                order.forEach((pin) => pin.remove());
                pins = pins.filter((pin) => !order.includes(pin));
                chain = [];
                if (pins.length) return this.drawPins(); // the pins left over can become another area

                this.stopPins();
                map.pm.enableGlobalEditMode(); // the corners can be dragged right away
            },

            drawPins() {
                pins.forEach((pin, i) => {
                    const state = (chain.includes(pin) ? ' kz-pin-linked' : '') + (pin === chain[0] ? ' kz-pin-first' : '');
                    pin.setIcon(L.divIcon({ className: 'kz-pin' + state, html: String(i + 1), iconSize: [26, 26] }));
                });
                this.pinCount = pins.length;
                this.linkedCount = chain.length;
                this.drawLine();
            },

            drawLine() {
                line?.setLatLngs(chain.map((pin) => pin.getLatLng()));
            },

            watch(layer) {
                layer.on('pm:edit pm:dragend', () => this.sync());
            },

            sync() {
                const fc = group.toGeoJSON();
                fc.features = fc.features.filter(polygonsOnly);
                this.$wire.area = fc.features.length ? JSON.stringify(fc) : '';
            },

            clearAll() {
                if (!confirm('Zonanın bütün sahəsi silinsin?')) return;
                if (this.pinning) this.stopPins();
                group.clearLayers();
                this.sync();
            },

            importGeoJson() {
                this.importError = '';
                try {
                    const data = JSON.parse(this.importText);
                    const before = group.getLayers().length;
                    this.addGeoJson(data);
                    if (group.getLayers().length === before) {
                        this.importError = 'Mətndə poliqon tapılmadı.';
                        return;
                    }
                    map.fitBounds(group.getBounds(), { padding: [24, 24] });
                    this.importText = '';
                    this.sync();
                } catch (e) {
                    this.importError = 'Düzgün GeoJSON deyil.';
                }
            },
        };
    };
</script>
