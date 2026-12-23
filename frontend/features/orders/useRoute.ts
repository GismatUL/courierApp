"use client";
import { useEffect, useState } from "react";
import { apiGet, apiPost } from "@/lib/api/client";
import type { Route } from "@/lib/api/types";
import type { Lang } from "@/lib/i18n";
import type { Point } from "@/features/orders/orderDraft";

/** A stop of the map: its letter in the form (A = pickup) and where it is. */
export type RouteStop = { letter: string; lat: number; lng: number };
export type RouteLine = { stops: RouteStop[]; path: [number, number][] | null; /** Addresses are filled in but could not be put on the map. */ failed?: boolean };

const EMPTY: RouteLine = { stops: [], path: null };
const letterOf = (i: number) => String.fromCharCode(65 + i);
const lineOf = (r: Route, letters: string[]): RouteLine => ({ stops: r.stops.flatMap((s, i) => (s ? [{ letter: letters[i], ...s }] : [])), path: r.path, failed: r.stops.every((s) => !s) });

/**
 * Where the filled-in addresses are and the road between them (POST /api/v1/route), 500 ms after the last change.
 * Unlike the price, no sample route: with no address the map is empty. If the API fails the map stays without a route.
 */
export function useRoute(points: Point[], lang: Lang): RouteLine {
  const [route, setRoute] = useState<RouteLine>(EMPTY);
  const filled = points.flatMap((p, i) => (p.address.trim().length >= 3 ? [{ letter: letterOf(i), address: p.address.trim(), place_id: p.placeId }] : []));
  const key = JSON.stringify(filled);

  useEffect(() => {
    const stops: typeof filled = JSON.parse(key);
    if (!stops.length) return setRoute(EMPTY);
    let live = true;
    const timer = setTimeout(() => {
      apiPost<Route>("/route", { stops: stops.map(({ address, place_id }) => ({ address, place_id })) }, lang)
        .then((r) => live && setRoute(lineOf(r, stops.map((s) => s.letter))))
        .catch(() => live && setRoute({ ...EMPTY, failed: true }));
    }, 500);
    return () => { live = false; clearTimeout(timer); };
  }, [key, lang]);

  return route;
}

/** The route of a placed order (GET /api/v1/track/{id}/route); asked once, it does not change. */
export function useTrackedRoute(trackingId: string | undefined, lang: Lang): RouteLine {
  const [route, setRoute] = useState<RouteLine>(EMPTY);
  useEffect(() => {
    if (!trackingId) return;
    let live = true;
    setRoute(EMPTY);
    apiGet<Route>(`/track/${encodeURIComponent(trackingId)}/route`, { lang, revalidate: 0 })
      .then((r) => live && setRoute(lineOf(r, r.stops.map((_, i) => letterOf(i)))))
      .catch(() => live && setRoute({ ...EMPTY, failed: true }));
    return () => { live = false; };
  }, [trackingId, lang]);
  return route;
}
