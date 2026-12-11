import { ApiError, apiGet } from "@/lib/api/client";
import type { City, CityPageInfo } from "@/lib/api/types";
import { AZ_REGIONS } from "@/lib/places";
import { ALL_CITY_SLUGS, cityInfo, type CityInfo } from "@/features/cities/cities";

/**
 * City content from the admin (Sayt › Şəhərlər): GET /cities for the list, GET /cities/{slug} for a landing
 * page. The bundled list and region defaults (cities.ts) are used only while the API can't be reached.
 */

type Region = { region: string; places: string[] };

async function activeCities(): Promise<City[] | null> {
  try {
    const cities = await apiGet<City[]>("/cities");
    return cities.length ? cities : null;
  } catch {
    return null;
  }
}

/** Places grouped by economic region, in the admin's order. */
export async function loadRegions(): Promise<Region[]> {
  const cities = await activeCities();
  if (!cities) return AZ_REGIONS;
  const regions: Region[] = [];
  for (const c of cities) {
    const group = regions.find((r) => r.region === c.region);
    if (group) group.places.push(c.name);
    else regions.push({ region: c.region, places: [c.name] });
  }
  return regions;
}

/** Cities marked popular in the admin, for the homepage links; null while the API is down or has none. */
export async function loadPopularCities(): Promise<{ name: string; slug: string }[] | null> {
  const cities = await activeCities();
  const popular = cities?.filter((c) => c.popular && c.slug) ?? [];
  return popular.length ? popular.map((c) => ({ name: c.name, slug: c.slug })) : null;
}

export async function loadCitySlugs(): Promise<string[]> {
  const cities = await activeCities();
  // An API without slugs (older than the city pages) counts as unavailable.
  return cities?.every((c) => c.slug) ? cities.map((c) => c.slug) : ALL_CITY_SLUGS;
}

/**
 * null = no such (active) city → 404. While the API has no cities at all, the site lists the bundled ones, so their
 * pages use the bundled facts too instead of linking to 404s.
 */
export async function loadCityPage(slug: string): Promise<CityInfo | null> {
  try {
    const c = await apiGet<CityPageInfo>(`/cities/${encodeURIComponent(slug)}`);
    return { name: c.name, slug: c.slug, region: c.region, neighbours: c.neighbours, speed: c.delivery_time, speedNote: c.delivery_note, vehicles: c.vehicles };
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) return (await activeCities()) ? null : cityInfo(slug);
    return cityInfo(slug);
  }
}
