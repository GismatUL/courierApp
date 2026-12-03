import { apiGet } from "@/lib/api/client";
import type { LegalPageInfo } from "@/lib/api/types";
import type { Support } from "@/lib/site";
import { LEGAL_FALLBACK, type LegalContent, type LegalSlug } from "@/features/legal/fallback";

const MONTHS = ["yanvar", "fevral", "mart", "aprel", "may", "iyun", "iyul", "avqust", "sentyabr", "oktyabr", "noyabr", "dekabr"];

/** "2026-12-02" → "2 dekabr 2026". */
const azDate = (iso: string) => {
  const [y, m, d] = iso.split("-").map(Number);
  return `${d} ${MONTHS[m - 1]} ${y}`;
};

/** Terms, privacy or consent from the admin (company details filled in by the API); the bundled text while it is down. */
export async function loadLegalPage(slug: LegalSlug, support: Support): Promise<LegalContent> {
  try {
    const p = await apiGet<LegalPageInfo>(`/legal/${slug}`);
    return {
      title: p.title,
      lead: p.lead,
      updated: azDate(p.revised_on),
      sections: p.sections.map((s) => ({ id: s.anchor, title: s.title, paragraphs: s.paragraphs })),
    };
  } catch {
    return LEGAL_FALLBACK[slug](support);
  }
}
