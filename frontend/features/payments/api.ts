import { apiSend } from "@/lib/api/client";
import type { Checkout } from "@/lib/api/types";
import type { Lang } from "@/lib/i18n";

/** Sends the browser to the card checkout (today the test provider's /payments/test page). */
export async function payOrder(trackingId: string, lang: Lang = "az"): Promise<void> {
  const checkout = await apiSend<Checkout>("POST", `/orders/${trackingId}/pay`, {}, lang);
  window.location.assign(checkout.checkout_url);
}
