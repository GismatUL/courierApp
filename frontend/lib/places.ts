import { useEffect, useState } from "react";
import { apiGet } from "@/lib/api/client";
import type { City } from "@/lib/api/types";

/**
 * Azerbaijan's places for delivery, grouped by the 14 economic regions (Presidential Decree of 7 July 2021).
 * Covers all 66 districts (rayonlar) and the cities of republican subordination; a name shared by a city
 * and its district (Lənkəran, Şəki, Yevlax) is listed once. Xırdalan (Abşeron district) is added as a major
 * delivery destination.
 */
export const AZ_REGIONS: { region: string; places: string[] }[] = [
  { region: "Bakı", places: ["Bakı"] },
  { region: "Abşeron-Xızı", places: ["Sumqayıt", "Xırdalan", "Abşeron", "Xızı"] },
  { region: "Dağlıq Şirvan", places: ["Şamaxı", "Ağsu", "İsmayıllı", "Qobustan"] },
  { region: "Gəncə-Daşkəsən", places: ["Gəncə", "Naftalan", "Daşkəsən", "Göygöl", "Goranboy", "Samux"] },
  { region: "Qarabağ", places: ["Xankəndi", "Şuşa", "Ağcabədi", "Ağdam", "Bərdə", "Füzuli", "Xocalı", "Xocavənd", "Tərtər"] },
  { region: "Qazax-Tovuz", places: ["Qazax", "Ağstafa", "Gədəbəy", "Şəmkir", "Tovuz"] },
  { region: "Quba-Xaçmaz", places: ["Quba", "Qusar", "Xaçmaz", "Siyəzən", "Şabran"] },
  { region: "Lənkəran-Astara", places: ["Lənkəran", "Astara", "Cəlilabad", "Lerik", "Masallı", "Yardımlı"] },
  { region: "Mərkəzi Aran", places: ["Mingəçevir", "Yevlax", "Ağdaş", "Göyçay", "Kürdəmir", "Ucar", "Zərdab"] },
  { region: "Mil-Muğan", places: ["Beyləqan", "İmişli", "Saatlı", "Sabirabad"] },
  { region: "Şəki-Zaqatala", places: ["Şəki", "Zaqatala", "Balakən", "Qax", "Qəbələ", "Oğuz"] },
  { region: "Şərqi Zəngəzur", places: ["Cəbrayıl", "Kəlbəcər", "Laçın", "Qubadlı", "Zəngilan"] },
  { region: "Şirvan-Salyan", places: ["Şirvan", "Salyan", "Biləsuvar", "Hacıqabul", "Neftçala"] },
  { region: "Naxçıvan", places: ["Naxçıvan", "Babək", "Culfa", "Kəngərli", "Ordubad", "Sədərək", "Şahbuz", "Şərur"] },
];

/** Every place, in region order (Bakı first). */
export const AZ_PLACES: string[] = AZ_REGIONS.flatMap((r) => r.places);

/** The cities featured in the Figma city dialog, shown first as quick picks. */
export const POPULAR_PLACES = ["Bakı", "Sumqayıt", "Xırdalan", "Gəncə", "Lənkəran", "Mingəçevir", "Naxçıvan", "Qəbələ", "Quba", "Şəki", "Şamaxı", "Şirvan"];

/** Case- and diacritic-insensitive match for Azerbaijani names (e.g. "seki" finds "Şəki"). */
export function matchesPlace(name: string, query: string): boolean {
  const fold = (s: string) =>
    s.toLocaleLowerCase("az").replace(/[əçğıöşüi̇]/g, (c) => ({ ə: "e", ç: "c", ğ: "g", ı: "i", ö: "o", ş: "s", ü: "u", "i̇": "i" })[c] ?? c);
  return fold(name).includes(fold(query.trim()));
}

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
