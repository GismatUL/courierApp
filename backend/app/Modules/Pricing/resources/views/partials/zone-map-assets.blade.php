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
    .kz-pin-x { position: absolute; top: -11px; right: -11px; display: grid; place-items: center; width: 18px; height: 18px; border: 1.5px solid #fff; border-radius: 9999px; background: #c72127; color: #fff; font: 700 13px/1 system-ui, sans-serif; cursor: pointer; }
    .kz-pin-x:hover { background: #9e1a1f; }
    .kz-mode-pins, .kz-mode-pins .leaflet-interactive:not(.kz-pin) { cursor: crosshair; }
    .kz-mode-remove .leaflet-interactive { cursor: pointer; }
    .kz-corner-btn { border: 0; border-radius: 8px; background: #c72127; color: #fff; padding: 7px 12px; font: 600 12px/1 system-ui, sans-serif; cursor: pointer; }
    .leaflet-popup-content:has(> .kz-corner-btn) { margin: 8px; }
    .kz-corner-btn:hover { background: #9e1a1f; }
</style>
<script>
    /**
     * Alpine data for a price-zone map.
     * cfg: { area: GeoJSON string|'' (the zone being edited), others: [{name, color, level, geojson}], color, editable }
     *
     * When editable, exactly one mode is active at a time (setMode):
     *   pins   - drop pins, drag them, connect them into an area
     *   rect   - rectangle from two corners
     *   edit   - drag corners, add one from a midpoint, click one to delete it
     *   move / cut / remove - act on whole areas
     * Every change goes through commit(), which feeds undo/redo and writes $wire.area (saved with the form).
     */
    window.kuryerZoneMap = function (cfg) {
        const BAKU = [40.4093, 49.8671];
        const HISTORY_LIMIT = 100;
        const polygonsOnly = (feature) => /Polygon$/.test(feature?.geometry?.type || feature?.type || '');

        // Kept out of the Alpine data on purpose: Alpine wraps its data in reactive proxies, and Leaflet/Geoman
        // compare objects by identity, so with a proxied map tools never switch off and their pins stay behind.
        let map = null;
        let group = null;
        let pins = []; // dropped pins (L.Marker), in the order they were placed
        let chain = []; // the connected ones, in the order they were connected
        let line = null; // preview of the connection
        let corner = null; // { layer, path } of the clicked corner while its popup is open
        let history = []; // snapshots, see snapshot()
        let step = 0;
        let savedArea = '';
        let cleanup = [];

        return {
            mode: '',
            pinCount: 0,
            linkedCount: 0,
            areaCount: 0,
            canUndo: false,
            canRedo: false,
            dirty: false,
            pinError: '',
            importText: '',
            importError: '',

            init() {
                // Going "back" with wire:navigate restores the page with the old map's markup still inside.
                this.$refs.map.replaceChildren();
                // Wheel zoom only after the map is clicked, so scrolling the page over the map scrolls the page.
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
                if (cfg.area) this.addGeoJson(JSON.parse(cfg.area));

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
                cleanup.forEach((off) => off());
                cleanup = [];
                map?.remove();
                map = null;
            },

            style() {
                return { color: cfg.color || '#2563EB', weight: 2, fillOpacity: 0.25 };
            },

            addGeoJson(data) {
                L.geoJSON(data, { filter: polygonsOnly, style: this.style() }).eachLayer((layer) => this.addArea(layer));
            },

            addArea(layer) {
                group.addLayer(layer);
                layer.on('pm:edit pm:dragend', () => { if (group.hasLayer(layer)) this.commit(); });
                layer.on('pm:markerdragstart', () => this.closeCorner());
                layer.on('pm:vertexclick', (e) => this.openCorner(layer, e.indexPath, e.markerEvent.target.getLatLng()));
            },

            enableDrawing() {
                map.pm.setLang('az', {
                    tooltips: {
                        firstVertex: 'Birinci nöqtəni qoyun',
                        continueLine: 'Növbəti nöqtəni qoyun',
                        finishPoly: 'Bitirmək üçün birinci nöqtəyə klikləyin',
                        finishRect: 'Bitirmək üçün klikləyin',
                    },
                }, 'en');
                map.pm.setGlobalOptions({
                    layerGroup: group, pathOptions: this.style(), snappable: true, snapDistance: 15,
                    preventMarkerRemoval: true, // corners are deleted from their popup, see openCorner()
                });

                map.on('click', (e) => {
                    if (this.mode === 'pins') this.addPin(e.latlng);
                    else this.closeCorner();
                });
                // Geoman is still finishing its own tool when these fire, so the mode changes right after.
                map.on('pm:create', (e) => { this.addArea(e.layer); this.commit(); setTimeout(() => map && this.setMode('edit')); });
                map.on('pm:remove', (e) => { group.removeLayer(e.layer); this.commit(); });
                map.on('pm:cut', (e) => {
                    group.removeLayer(e.originalLayer);
                    if (e.layer) this.addArea(e.layer);
                    this.commit();
                    setTimeout(() => map && this.setMode('edit'));
                });

                const onKey = (e) => this.onKey(e);
                document.addEventListener('keydown', onKey);
                cleanup.push(() => document.removeEventListener('keydown', onKey));

                // Pins that are not an area yet would be lost without a word, so saving waits for them.
                const form = this.$el.closest('form');
                const onSubmit = (e) => {
                    if (!pins.length) return;
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    this.pinError = 'Yadda saxlamazdan əvvəl nöqtələri birləşdirin və ya silin.';
                    this.$el.scrollIntoView({ block: 'center', behavior: 'smooth' });
                };
                form?.addEventListener('submit', onSubmit, true);
                cleanup.push(() => form?.removeEventListener('submit', onSubmit, true));

                this.resetHistory();
                this.setMode(group.getLayers().length ? 'edit' : 'pins');
            },

            /* ---------- modes ---------- */

            /** Switches everything off, then the asked mode on. Leaving pin mode drops unconnected pins (undo brings them back). */
            setMode(mode) {
                this.closeCorner();
                map.pm.disableDraw();
                map.pm.disableGlobalEditMode();
                map.pm.disableGlobalDragMode();
                map.pm.disableGlobalRemovalMode();
                map.pm.disableGlobalCutMode();
                map.doubleClickZoom.enable();
                if (mode !== 'pins' && pins.length) {
                    this.clearPins();
                    this.commit();
                }

                const box = map.getContainer();
                box.classList.toggle('kz-mode-pins', mode === 'pins');
                box.classList.toggle('kz-mode-remove', mode === 'remove');
                this.mode = mode;

                if (mode === 'pins') map.doubleClickZoom.disable(); // two quick pins are not a zoom
                if (mode === 'rect') map.pm.enableDraw('Rectangle');
                if (mode === 'edit') map.pm.enableGlobalEditMode();
                if (mode === 'move') map.pm.enableGlobalDragMode();
                if (mode === 'cut') map.pm.enableGlobalCutMode();
                if (mode === 'remove') map.pm.enableGlobalRemovalMode();
            },

            onKey(e) {
                if (/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) || e.target.isContentEditable) return;
                const key = e.key.toLowerCase();
                if ((e.ctrlKey || e.metaKey) && (key === 'z' || key === 'y')) {
                    e.preventDefault();
                    if (key === 'y' || e.shiftKey) this.redo();
                    else this.undo();
                } else if (corner && (key === 'delete' || key === 'backspace')) {
                    e.preventDefault();
                    this.removeCorner();
                } else if (key === 'escape') {
                    if (corner) this.closeCorner();
                    else if (this.mode === 'rect' || this.mode === 'cut') this.setMode('edit');
                }
            },

            /* ---------- pins ---------- */

            makePin(latlng) {
                const pin = L.marker(latlng, { draggable: true, autoPan: true, pmIgnore: true, snapIgnore: true });
                pin.on('drag', () => this.drawLine());
                pin.on('dragend', () => this.commit());
                pin.on('contextmenu', () => this.removePin(pin));
                pin.on('click', (e) => {
                    if (e.originalEvent.target.closest?.('.kz-pin-x')) this.removePin(pin);
                    else this.linkPin(pin);
                });
                pins.push(pin);
                return pin;
            },

            addPin(latlng) {
                const pin = this.makePin(latlng);
                this.drawPins();
                pin.addTo(map);
                this.commit();
            },

            removePin(pin) {
                pin.remove();
                pins = pins.filter((other) => other !== pin);
                chain = chain.filter((other) => other !== pin);
                this.drawPins();
                this.commit();
            },

            clearPins() {
                pins.forEach((pin) => pin.remove());
                pins = [];
                chain = [];
                this.drawPins();
            },

            linkPin(pin) {
                if (pin === chain[0] && chain.length >= 3) return this.finishPins(chain);
                if (pin === chain.at(-1)) chain.pop(); // clicking the last one again disconnects it
                else if (!chain.includes(pin)) chain.push(pin);
                else return;
                this.drawPins();
                this.commit();
            },

            /** Connects every pin: the ones already connected first, then the rest in the order they were placed. */
            connectPins() {
                this.finishPins([...chain, ...pins.filter((pin) => !chain.includes(pin))]);
            },

            finishPins(order) {
                if (order.length < 3) return;
                const layer = L.polygon(order.map((pin) => pin.getLatLng()), this.style()).addTo(map);
                if (layer.pm.hasSelfIntersection()) {
                    layer.remove();
                    this.pinError = 'Bu ardıcıllıqla xətlər bir-birini kəsir. Nöqtələri kənar boyunca növbə ilə klikləyin və ya yerini dəyişin.';
                    return;
                }
                this.addArea(layer);

                order.forEach((pin) => pin.remove());
                pins = pins.filter((pin) => !order.includes(pin));
                chain = [];
                this.drawPins();
                this.commit();
                if (!pins.length) this.setMode('edit'); // pins left over can become another area
            },

            drawPins() {
                pins.forEach((pin, i) => {
                    const state = (chain.includes(pin) ? ' kz-pin-linked' : '') + (pin === chain[0] ? ' kz-pin-first' : '');
                    pin.setIcon(L.divIcon({
                        className: 'kz-pin' + state,
                        html: `<span>${i + 1}</span><span class="kz-pin-x" title="Nöqtəni sil">&times;</span>`,
                        iconSize: [26, 26],
                    }));
                });
                this.pinError = '';
                this.pinCount = pins.length;
                this.linkedCount = chain.length;
                this.drawLine();
            },

            drawLine() {
                line ??= L.polyline([], { color: '#2563EB', weight: 3, dashArray: '6 6', interactive: false, pmIgnore: true });
                line.setLatLngs(chain.map((pin) => pin.getLatLng()));
                if (chain.length) line.addTo(map);
                else line.remove();
            },

            /* ---------- corners of a finished area ---------- */

            openCorner(layer, path, latlng) {
                if (this.mode !== 'edit') return;
                this.closeCorner();
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'kz-corner-btn';
                button.textContent = this.ringOf(layer, path).length > 3 ? 'Nöqtəni sil' : 'Sahəni sil';
                button.addEventListener('click', () => this.removeCorner());
                const popup = L.popup({ closeButton: false, minWidth: 0, offset: [0, -4], autoPan: false }).setLatLng(latlng).setContent(button);
                popup.on('remove', () => { if (corner?.popup === popup) corner = null; });
                corner = { layer, path, popup };
                popup.openOn(map);
            },

            closeCorner() {
                corner?.popup.remove();
                corner = null;
            },

            /** The ring (array of corners) that an index path such as [ring, i] or [polygon, ring, i] points into. */
            ringOf(layer, path) {
                return path.slice(0, -1).reduce((list, i) => list[i], layer.getLatLngs());
            },

            removeCorner() {
                if (!corner) return;
                const { layer, path } = corner;
                this.closeCorner();

                map.pm.disableGlobalEditMode();
                const latlngs = layer.getLatLngs();
                const ring = this.ringOf(layer, path);
                if (ring.length > 3) {
                    ring.splice(path.at(-1), 1);
                } else {
                    // Three corners are the minimum: the whole ring goes, a hole alone or the area with its holes.
                    const polygon = path.slice(0, -2).reduce((list, i) => list[i], latlngs);
                    const ringIndex = path.at(-2);
                    if (ringIndex > 0) polygon.splice(ringIndex, 1);
                    else if (path.length === 3 && latlngs.length > 1) latlngs.splice(path[0], 1);
                    else group.removeLayer(layer);
                }
                if (group.hasLayer(layer)) layer.setLatLngs(latlngs);
                map.pm.enableGlobalEditMode();
                this.commit();
            },

            /* ---------- history and form value ---------- */

            area() {
                const fc = group.toGeoJSON();
                fc.features = fc.features.filter(polygonsOnly);
                return fc.features.length ? JSON.stringify(fc) : '';
            },

            snapshot() {
                return {
                    area: this.area(),
                    pins: JSON.stringify(pins.map((pin) => [pin.getLatLng().lat, pin.getLatLng().lng])),
                    chain: JSON.stringify(chain.map((pin) => pins.indexOf(pin))),
                };
            },

            commit() {
                const now = this.snapshot();
                const last = history[step];
                if (last && last.area === now.area && last.pins === now.pins && last.chain === now.chain) return;
                this.pinError = '';
                history = [...history.slice(0, step + 1), now].slice(-HISTORY_LIMIT);
                step = history.length - 1;
                this.sync(now);
            },

            sync(now) {
                if ((this.$wire.area || '') !== now.area) this.$wire.area = now.area;
                this.areaCount = group.getLayers().length;
                this.canUndo = step > 0;
                this.canRedo = step < history.length - 1;
                this.dirty = now.area !== savedArea || pins.length > 0;
            },

            resetHistory() {
                history = [this.snapshot()];
                step = 0;
                savedArea = history[0].area;
                this.areaCount = group.getLayers().length;
                this.canUndo = this.canRedo = this.dirty = false;
            },

            undo() { this.restore(step - 1); },
            redo() { this.restore(step + 1); },

            restore(target) {
                const to = history[target];
                if (!to) return;
                const mode = this.mode;
                this.clearPins(); // before setMode, so that it has nothing to commit
                this.setMode('');
                group.clearLayers();
                if (to.area) this.addGeoJson(JSON.parse(to.area));
                JSON.parse(to.pins).forEach((latlng) => this.makePin(latlng).setIcon(L.divIcon()).addTo(map));
                chain = JSON.parse(to.chain).map((i) => pins[i]);
                this.drawPins();
                step = target;
                this.sync(to);
                this.setMode(pins.length || (mode === 'pins' && !to.area) ? 'pins' : mode);
            },

            /** After saving: shows the shape as stored (the server repairs and closes it). */
            load(geojson) {
                const mode = this.mode;
                this.setMode('');
                group.clearLayers();
                if (geojson) this.addGeoJson(JSON.parse(geojson));
                this.resetHistory();
                this.setMode(mode);
            },

            clearAll() {
                this.clearPins();
                this.setMode('');
                group.clearLayers();
                this.commit();
                this.setMode('pins');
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
                    this.commit();
                    if (!pins.length) this.setMode('edit');
                } catch (e) {
                    this.importError = 'Düzgün GeoJSON deyil.';
                }
            },
        };
    };
</script>
