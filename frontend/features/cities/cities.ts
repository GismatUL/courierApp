import { AZ_PLACES, AZ_REGIONS } from "@/lib/places";
import { slugify } from "@/lib/slug";

export const cityHref = (name: string) => `/cities/${slugify(name)}`;

export type CityInfo = { name: string; slug: string; region: string; neighbours: string[]; speed: string; speedNote: string; vehicles: string };

/** City page facts. Delivery times are the service promise per area; check them against operations. */
export function cityInfo(slug: string): CityInfo | null {
  for (const r of AZ_REGIONS) {
    const name = r.places.find((p) => slugify(p) === slug);
    if (!name) continue;
    const neighbours = r.places.filter((p) => p !== name);
    if (name === "Bakı")
      return { name, slug, region: r.region, neighbours: ["Sumqayıt", "Xırdalan", "Abşeron"], speed: "30–60 dəqiqə", speedNote: "Şəhər daxilində sürətli çatdırılma: ən yaxın kuryer dərhal yola çıxır.", vehicles: "Piyada, moto, avtomobil və yük maşını" };
    if (r.region === "Abşeron-Xızı")
      return { name, slug, region: r.region, neighbours: ["Bakı", ...neighbours], speed: "1–2 saat", speedNote: "Bakı ilə arasında gün ərzində bir neçə dəfə, şəhər daxilində isə sürətli çatdırılma.", vehicles: "Moto, avtomobil və yük maşını" };
    return { name, slug, region: r.region, neighbours, speed: "Həmin gün", speedNote: "Bakıdan və Bakıya şəhərlərarası çatdırılma həmin gün, uzaq rayonlara növbəti gün.", vehicles: "Avtomobil və yük maşını; şəhər daxilində moto" };
  }
  return null;
}

export const ALL_CITY_SLUGS = AZ_PLACES.map(slugify);
