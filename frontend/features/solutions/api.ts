import { apiGet } from "@/lib/api/client";
import type { SolutionInfo } from "@/lib/api/types";
import { SOLUTIONS, type Solution } from "@/features/solutions/solutions";

/** Industry pages from the admin (Sayt › Həllər); the bundled SOLUTIONS while the API is down. */
const fromApi = (s: SolutionInfo): Solution => ({
  slug: s.slug, icon: s.icon, title: s.title, short: s.short, lead: s.lead,
  points: s.points.map((p) => [p.title, p.text] as [string, string]), vehicle: s.vehicle, extras: s.extras, business: s.business,
});

export async function loadSolutions(): Promise<Solution[]> {
  try {
    return (await apiGet<SolutionInfo[]>("/solutions")).map(fromApi);
  } catch {
    return SOLUTIONS;
  }
}
