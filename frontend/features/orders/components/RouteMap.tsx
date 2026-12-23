"use client";
import { useEffect, useRef, useState } from "react";
import clsx from "clsx";
import { BAKU, loadLeaflet, tiles } from "@/lib/leaflet";
import type { RouteLine } from "@/features/orders/useRoute";

/* eslint-disable @typescript-eslint/no-explicit-any */

const pin = (L: any, letter: string) =>
  L.divIcon({
    className: "",
    html: `<div style="width:28px;height:28px;border-radius:50%;background:#d0202c;color:#fff;font:700 13px/22px sans-serif;text-align:center;border:3px solid #fff;box-sizing:border-box;box-shadow:0 2px 8px rgba(0,0,0,.35)">${letter}</div>`,
    iconSize: [28, 28],
    iconAnchor: [14, 14],
  });

/**
 * The order's route on a real map: lettered stops joined by the road, or by a straight dashed line while the road is
 * unknown. The desktop and mobile forms are both in the page, so the map is only created once its box is visible.
 */
export function RouteMap({ route, className, empty = "Ünvanları daxil edin — marşrut burada görünəcək." }: {
  route: RouteLine; className?: string;
  /** Shown while there is no stop to draw. */
  empty?: string;
}) {
  const box = useRef<HTMLDivElement>(null);
  const [ready, setReady] = useState<{ L: any; map: any; layer: any } | null>(null);
  const [failed, setFailed] = useState(false);
  const fit = useRef(() => {});

  useEffect(() => {
    const el = box.current;
    if (!el) return;
    let live = true;
    let started = false;
    let map: any;
    const observer = new ResizeObserver(() => {
      if (!el.clientWidth) return;
      if (map) { map.invalidateSize(); fit.current(); return; }
      if (started) return;
      started = true;
      loadLeaflet().then((L) => {
        if (!live) return;
        // No wheel zoom, and no dragging by touch: the page must keep scrolling over the map.
        map = L.map(el, { scrollWheelZoom: false, dragging: !L.Browser.mobile, touchZoom: true }).setView([BAKU.lat, BAKU.lng], 11);
        tiles(L).addTo(map);
        setReady({ L, map, layer: L.layerGroup().addTo(map) });
      }, () => live && setFailed(true));
    });
    observer.observe(el);
    return () => { live = false; observer.disconnect(); map?.remove(); setReady(null); };
  }, []);

  useEffect(() => {
    if (!ready) return;
    const { L, map, layer } = ready;
    layer.clearLayers();
    const stops = route.stops.map((s) => [s.lat, s.lng] as [number, number]);
    const line = route.path ?? stops;
    if (line.length > 1) {
      L.polyline(line, { color: "#fff", weight: 9, opacity: 0.9 }).addTo(layer);
      L.polyline(line, { color: "#d0202c", weight: 5, dashArray: route.path ? undefined : "2 10" }).addTo(layer);
    }
    route.stops.forEach((s) => L.marker([s.lat, s.lng], { icon: pin(L, s.letter), interactive: false, keyboard: false }).addTo(layer));
    fit.current = () => {
      if (!stops.length) map.setView([BAKU.lat, BAKU.lng], 11, { animate: false });
      else map.fitBounds(L.latLngBounds([...line, ...stops]), { padding: [32, 32], maxZoom: 15, animate: false });
    };
    fit.current();
  }, [ready, route]);

  return (
    <div role="region" aria-label="Marşrutun xəritəsi" className={clsx("relative isolate z-0 overflow-hidden rounded-2xl bg-surface", className)}>
      <div ref={box} className="absolute inset-0" />
      {(failed || !route.stops.length) && (
        <p className="pointer-events-none absolute inset-x-3 top-3 z-[1000] ml-10 rounded-xl bg-card/95 px-3 py-2 text-[13px] font-semibold leading-[1.4] text-muted">
          {failed ? "Xəritəni yükləmək alınmadı." : route.failed ? "Marşrutu xəritədə göstərmək alınmadı." : empty}
        </p>
      )}
    </div>
  );
}
