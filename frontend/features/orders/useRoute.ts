"use client";
import { useEffect, useState } from "react";
import { apiPost } from "@/lib/api/client";
import type { Route } from "@/lib/api/types";
import type { Lang } from "@/lib/i18n";
import type { Point } from "@/features/orders/orderDraft";

/** A stop of the map: its letter in the form (A = pickup) and where it is. */
export type RouteStop = { letter: string; lat: number; lng: number };
export type RouteLine = { stops: RouteStop[]; path: [number, number][] | null; /** Addresses are filled in but could not be put on the map. */ failed?: boolean };

const EMPTY: RouteLine = { stops: [], path: null };

/**
 * Where the filled-in addresses are and the road between them (POST /api/v1/route), 500 ms after the last change.
 * Unlike the price, no sample route: with no address the map is empty. If the API fails the map stays without a route.
 */
export function useRoute(points: Point[], lang: Lang): RouteLine {
  const [route, setRoute] = useState<RouteLine>(EMPTY);
  const filled = points.flatMap((p, i) => (p.address.trim().length >= 3 ? [{ letter: String.fromCharCode(65 + i), address: p.address.trim(), place_id: p.placeId }] : []));
  const key = JSON.stringify(filled);

  useEffect(() => {
    const stops: typeof filled = JSON.parse(key);
    if (!stops.length) return setRoute(EMPTY);
    let live = true;
    const timer = setTimeout(() => {
      apiPost<Route>("/route", { stops: stops.map(({ address, place_id }) => ({ address, place_id })) }, lang)
        .then((r) => live && setRoute({ stops: r.stops.flatMap((s, i) => (s ? [{ letter: stops[i].letter, ...s }] : [])), path: r.path, failed: r.stops.every((s) => !s) }))
        .catch(() => live && setRoute({ ...EMPTY, failed: true }));
    }, 500);
    return () => { live = false; clearTimeout(timer); };
  }, [key, lang]);

  return route;
}
