"use client";
import { useEffect, useRef, useState } from "react";
import { Loader2, X } from "lucide-react";

type LatLng = { lat: number; lng: number };

const BAKU: LatLng = { lat: 40.4093, lng: 49.8671 };
const LEAFLET = "https://unpkg.com/leaflet@1.9.4/dist/leaflet";

/* eslint-disable @typescript-eslint/no-explicit-any */
let leaflet: Promise<any> | null = null;

/** Leaflet from unpkg, as on the admin zone map (no API key, OpenStreetMap tiles); loaded once, on first use. */
function loadLeaflet(): Promise<any> {
  const w = window as any;
  if (w.L) return Promise.resolve(w.L);
  leaflet ??= new Promise((resolve, reject) => {
    const css = document.createElement("link");
    css.rel = "stylesheet";
    css.href = `${LEAFLET}.css`;
    document.head.appendChild(css);
    const script = document.createElement("script");
    script.src = `${LEAFLET}.js`;
    script.onload = () => resolve(w.L);
    script.onerror = () => { leaflet = null; reject(new Error("leaflet")); };
    document.head.appendChild(script);
  });
  return leaflet;
}

type Props = {
  /** Where the pin starts: the chosen suggestion, else the centre of Baku. */
  start?: LatLng | null;
  /** Text shown above the map (the address being placed). */
  address: string;
  busy?: boolean;
  error?: string | null;
  onConfirm: (point: LatLng) => void;
  onClose: () => void;
};

/** Full-screen map dialog: tap or drag the pin to the building, then confirm. */
export function MapPicker({ start, address, busy, error, onConfirm, onClose }: Props) {
  const box = useRef<HTMLDivElement>(null);
  const [point, setPoint] = useState<LatLng>(start ?? BAKU);
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    let map: any;
    let live = true;
    loadLeaflet().then((L) => {
      if (!live || !box.current) return;
      const at = start ?? BAKU;
      map = L.map(box.current, { zoomControl: true }).setView([at.lat, at.lng], start ? 17 : 12);
      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
      }).addTo(map);
      const icon = L.divIcon({
        className: "",
        html: '<div style="width:28px;height:28px;border-radius:50% 50% 50% 0;background:#d0202c;transform:rotate(-45deg);border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.35)"></div>',
        iconSize: [28, 28],
        iconAnchor: [14, 28],
      });
      const marker = L.marker([at.lat, at.lng], { draggable: true, icon }).addTo(map);
      const move = (ll: { lat: number; lng: number }) => { marker.setLatLng(ll); setPoint({ lat: ll.lat, lng: ll.lng }); };
      marker.on("dragend", () => move(marker.getLatLng()));
      map.on("click", (e: any) => move(e.latlng));
    }, () => live && setFailed(true));
    const esc = (e: KeyboardEvent) => e.key === "Escape" && onClose();
    window.addEventListener("keydown", esc);
    return () => { live = false; window.removeEventListener("keydown", esc); map?.remove(); };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  return (
    <div role="dialog" aria-modal="true" aria-label="Ünvanı xəritədə seçin" className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-0 sm:p-6">
      <div className="flex h-full w-full max-w-3xl flex-col overflow-hidden bg-card sm:h-[80vh] sm:rounded-3xl">
        <div className="flex items-start gap-3 border-b border-line px-5 py-4">
          <div className="min-w-0 flex-1">
            <p className="text-lg font-bold text-ink">Ünvanı xəritədə seçin</p>
            <p className="truncate text-sm text-muted">{address.trim() || "Binaya toxunun və ya nişanı sürüşdürün"}</p>
          </div>
          <button type="button" onClick={onClose} aria-label="Bağla" className="rounded-full p-1.5 text-muted hover:bg-surface"><X className="size-5" /></button>
        </div>
        <div className="relative flex-1">
          <div ref={box} className="absolute inset-0" />
          {failed && (
            <p className="absolute inset-0 flex items-center justify-center p-6 text-center text-sm text-muted">Xəritəni yükləmək alınmadı. İnterneti yoxlayıb yenidən cəhd edin.</p>
          )}
        </div>
        <div className="flex flex-col gap-2 border-t border-line px-5 py-4 sm:flex-row sm:items-center">
          <p className="flex-1 text-xs text-muted">
            Nişanı binanın üzərinə qoyun. Qiymət bu nöqtəyə görə hesablanır; ünvan mətni yazdığınız kimi qalır.
            {error && <span className="mt-1 block text-rose-600">{error}</span>}
          </p>
          <button
            type="button"
            disabled={busy || failed}
            onClick={() => onConfirm(point)}
            className="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-5 py-3 text-sm font-semibold text-white disabled:opacity-60"
          >
            {busy && <Loader2 className="size-4 animate-spin" />}Bu nöqtəni seç
          </button>
        </div>
      </div>
    </div>
  );
}
