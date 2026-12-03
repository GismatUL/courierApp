"use client";
import { useEffect, useState } from "react";
import { apiGet } from "@/lib/api/client";
import type { City } from "@/lib/api/types";
import { AZ_PLACES, AZ_REGIONS, POPULAR_PLACES } from "@/lib/places";

export type Places = { regions: typeof AZ_REGIONS; places: string[]; popular: string[] };
const BUNDLED: Places = { regions: AZ_REGIONS, places: AZ_PLACES, popular: POPULAR_PLACES };

let loaded: Promise<Places> | null = null;

/** Builds the picker's groups from GET /cities (admin order, regions in order of first appearance). */
function fromApi(cities: City[]): Places {
  const regions: Places["regions"] = [];
  for (const c of cities) {
    const group = regions.find((r) => r.region === c.region);
    if (group) group.places.push(c.name);
    else regions.push({ region: c.region, places: [c.name] });
  }
  // Quick picks keep the design's order; ones added in the admin follow.
  const rank = (name: string) => (POPULAR_PLACES.indexOf(name) + POPULAR_PLACES.length + 1) % (POPULAR_PLACES.length + 1);
  const popular = cities.filter((c) => c.popular).map((c) => c.name).sort((a, b) => rank(a) - rank(b));
  return { regions, places: cities.map((c) => c.name), popular };
}

/**
 * Delivery places managed in the admin (Sayt › Şəhərlər). Fetched once per page load; the bundled list above
 * shows until then and stays if the API is down or has no active cities.
 */
export function usePlaces(): Places {
  const [places, setPlaces] = useState<Places>(BUNDLED);
  useEffect(() => {
    loaded ??= apiGet<City[]>("/cities").then((c) => (c.length ? fromApi(c) : BUNDLED), () => {
      loaded = null;
      return BUNDLED;
    });
    let live = true;
    loaded.then((p) => live && setPlaces(p));
    return () => { live = false; };
  }, []);
  return places;
}
