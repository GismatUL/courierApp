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
