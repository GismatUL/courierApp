import type { AccountType } from "@/lib/api/types";

/** Where login / SMS sign-in continue (e.g. back to the order form); defaults to the dashboard. */
export function afterLogin(): string {
  try {
    const next = sessionStorage.getItem("after-login");
    sessionStorage.removeItem("after-login");
    return next?.startsWith("/") && !next.startsWith("//") ? next : "/dashboard";
  } catch {
    return "/dashboard";
  }
}

/** What the SMS screen (/login/verify) confirms; kept in this tab's sessionStorage, never in the URL. */
export type SmsFlow = { flow: "login" | "courier"; phone: string; type?: AccountType; resendAfter?: number };
export function saveSmsFlow(f: SmsFlow) {
  try { sessionStorage.setItem("sms-flow", JSON.stringify(f)); } catch {}
}
export function readSmsFlow(): SmsFlow | null {
  try { return JSON.parse(sessionStorage.getItem("sms-flow") ?? "null"); } catch { return null; }
}

/** Shown once on /login after a visitor's order confirmed their number: the order, and whether an account was opened for it. */
export type OrderNotice = { trackingId: string; phone: string; created: boolean };
export function saveOrderNotice(n: OrderNotice) {
  try { sessionStorage.setItem("order-notice", JSON.stringify(n)); } catch {}
}
export function takeOrderNotice(): OrderNotice | null {
  try {
    const n = JSON.parse(sessionStorage.getItem("order-notice") ?? "null");
    sessionStorage.removeItem("order-notice");
    return n;
  } catch {
    return null;
  }
}
