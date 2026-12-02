import { apiGet } from "@/lib/api/client";
import type { AddressSuggestion } from "@/lib/api/types";
import type { Lang } from "@/lib/i18n";

/** Real addresses in Azerbaijan for what the visitor typed (the server asks the maps provider and caches it). */
export async function searchAddresses(q: string, lang: Lang): Promise<AddressSuggestion[]> {
  return apiGet<AddressSuggestion[]>(`/places?q=${encodeURIComponent(q)}`, { lang, revalidate: 0 });
}
