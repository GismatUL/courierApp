/* eslint-disable @typescript-eslint/no-explicit-any */
export type LatLng = { lat: number; lng: number };

export const BAKU: LatLng = { lat: 40.4093, lng: 49.8671 };
const LEAFLET = "https://unpkg.com/leaflet@1.9.4/dist/leaflet";

let leaflet: Promise<any> | null = null;

/** Leaflet from unpkg, as on the admin zone map (no API key, OpenStreetMap tiles); loaded once, on first use. */
export function loadLeaflet(): Promise<any> {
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

export const tiles = (L: any) =>
  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  });
