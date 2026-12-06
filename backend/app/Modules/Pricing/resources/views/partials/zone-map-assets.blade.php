{{-- Leaflet + Geoman (polygon drawing) on OpenStreetMap tiles; no API key needed. Include inside @assets. --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.min.js"></script>
<script>
    /**
     * Alpine data for a price-zone map.
     * cfg: { area: GeoJSON string|'' (the zone being edited), others: [{name, color, level, geojson}], color, editable }
     * When editable, the drawn shapes are written to $wire.area as a FeatureCollection (saved with the form).
     */
    window.kuryerZoneMap = function (cfg) {
        const BAKU = [40.4093, 49.8671];
        const polygonsOnly = (feature) => /Polygon$/.test(feature?.geometry?.type || feature?.type || '');

        return {
            map: null,
            group: null,
            importText: '',
            importError: '',

            init() {
                // Wheel zoom only after the map is clicked, so scrolling the page over the map scrolls the page.
                this.map = L.map(this.$refs.map, { zoomControl: true, scrollWheelZoom: false }).setView(BAKU, 11);
                this.map.on('click focus', () => this.map.scrollWheelZoom.enable());
                this.map.on('mouseout blur', () => this.map.scrollWheelZoom.disable());
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                }).addTo(this.map);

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
                    }).bindTooltip(`${zone.name} · səviyyə ${zone.level}`, { sticky: true }).addTo(this.map);
                    if (cfg.editable) layer.bringToBack();
                    all.extend(layer.getBounds());
                });

                this.group = L.featureGroup().addTo(this.map);
                this.load(cfg.area);

                if (this.group.getLayers().length) {
                    this.map.fitBounds(this.group.getBounds(), { padding: [24, 24] });
                } else if (all.isValid()) {
                    this.map.fitBounds(all, { padding: [24, 24] });
                }

                if (cfg.editable) this.enableDrawing();

                // The map may be laid out after Alpine starts (wire:navigate, sidebar animation).
                setTimeout(() => this.map.invalidateSize(), 150);
            },

            style() {
                return { color: cfg.color || '#2563EB', weight: 2, fillOpacity: 0.25 };
            },

            /** Replaces the editable shapes with a GeoJSON string. */
            load(geojson) {
                this.group.clearLayers();
                if (!geojson) return;
                this.addGeoJson(JSON.parse(geojson));
            },

            addGeoJson(data) {
                L.geoJSON(data, { filter: polygonsOnly, style: this.style() }).eachLayer((layer) => {
                    this.group.addLayer(layer);
                    this.watch(layer);
                });
            },

            enableDrawing() {
                this.map.pm.addControls({
                    position: 'topleft',
                    drawMarker: false, drawCircleMarker: false, drawPolyline: false, drawCircle: false, drawText: false,
                    drawRectangle: true, drawPolygon: true, editMode: true, dragMode: true, cutPolygon: true,
                    removalMode: true, rotateMode: false,
                });
                this.map.pm.setGlobalOptions({ layerGroup: this.group, pathOptions: this.style(), snappable: true, snapDistance: 15 });

                this.map.on('pm:create', (e) => { this.group.addLayer(e.layer); this.watch(e.layer); this.sync(); });
                this.map.on('pm:remove', (e) => { this.group.removeLayer(e.layer); this.sync(); });
                this.map.on('pm:cut', (e) => {
                    this.group.removeLayer(e.originalLayer);
                    if (e.layer) { this.group.addLayer(e.layer); this.watch(e.layer); }
                    this.sync();
                });
            },

            watch(layer) {
                layer.on('pm:edit pm:dragend', () => this.sync());
            },

            sync() {
                const fc = this.group.toGeoJSON();
                fc.features = fc.features.filter(polygonsOnly);
                this.$wire.area = fc.features.length ? JSON.stringify(fc) : '';
            },

            clearAll() {
                if (!confirm('Zonanın bütün sahəsi silinsin?')) return;
                this.group.clearLayers();
                this.sync();
            },

            importGeoJson() {
                this.importError = '';
                try {
                    const data = JSON.parse(this.importText);
                    const before = this.group.getLayers().length;
                    this.addGeoJson(data);
                    if (this.group.getLayers().length === before) {
                        this.importError = 'Mətndə poliqon tapılmadı.';
                        return;
                    }
                    this.map.fitBounds(this.group.getBounds(), { padding: [24, 24] });
                    this.importText = '';
                    this.sync();
                } catch (e) {
                    this.importError = 'Düzgün GeoJSON deyil.';
                }
            },
        };
    };
</script>
