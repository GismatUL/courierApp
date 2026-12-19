import { apiGet } from "@/lib/api/client";
import type { AddressSuggestion } from "@/lib/api/types";
import type { Lang } from "@/lib/i18n";

/** Real addresses in Azerbaijan for what the visitor typed (the server asks the maps provider and caches it). */
export async function searchAddresses(q: string, lang: Lang): Promise<AddressSuggestion[]> {
  return apiGet<AddressSuggestion[]>(`/places?q=${encodeURIComponent(q)}`, { lang, revalidate: 0 });
}

/**
 * A point the visitor put on the map ("Xəritədə seç"). The typed text is kept as the address (priced from the pin);
 * without text the server names the point by the nearest known address.
 */
export async function pinAddress(lat: number, lng: number, label: string, lang: Lang): Promise<AddressSuggestion> {
  const q = new URLSearchParams({ lat: lat.toFixed(6), lng: lng.toFixed(6) });
  if (label.trim()) q.set("label", label.trim());
  return apiGet<AddressSuggestion>(`/places/pin?${q.toString()}`, { lang, revalidate: 0 });
}
