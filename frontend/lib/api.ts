/**
 * Client for the Kuryer.net API (backend/, Laravel, /api/v1).
 * Browser requests carry the Sanctum session cookie, so every state-changing request first fetches
 * /sanctum/csrf-cookie and echoes the XSRF-TOKEN cookie back in the X-XSRF-TOKEN header.
 * In production the API must be on a sibling subdomain (api.kuryer.net) with SESSION_DOMAIN=.kuryer.net
 * so this page can read that cookie.
 */
import type { Lang } from "./i18n";

export const API_URL = (process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8010/api/v1").replace(/\/$/, "");
const API_ORIGIN = API_URL.replace(/\/api\/v\d+$/, "");

/** A non-2xx response. `errors` holds Laravel's per-field validation messages (422). */
export class ApiError extends Error {
  constructor(
    message: string,
    public status: number,
    public errors: Record<string, string[]> = {},
  ) {
    super(message);
  }
}

const GENERIC: Record<Lang, string> = {
  az: "Bağlantı alınmadı. Bir az sonra yenidən cəhd edin.",
  ru: "Не удалось связаться с сервером. Попробуйте позже.",
  en: "Could not reach the server. Please try again later.",
};

async function parse<T>(res: Response, lang: Lang): Promise<T> {
  const body = await res.json().catch(() => null);
  if (!res.ok) throw new ApiError(body?.message || GENERIC[lang], res.status, body?.errors ?? {});
  return body?.data as T;
}

/** GET. On the server a public resource is cached for `revalidate` seconds (Next fetch cache); in the browser it carries the session cookie. */
export async function apiGet<T>(path: string, { lang = "az", revalidate = 300 }: { lang?: Lang; revalidate?: number } = {}): Promise<T> {
  let res: Response;
  try {
    res = await fetch(`${API_URL}${path}`, {
      headers: { Accept: "application/json", "Accept-Language": lang },
      credentials: "include",
      next: { revalidate },
    });
  } catch {
    throw new ApiError(GENERIC[lang], 0);
  }
  return parse<T>(res, lang);
}

function xsrfToken(): string {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : "";
}

/**
 * State-changing request from the browser with the session cookie and CSRF token (fetched once; every API
 * response refreshes the XSRF-TOKEN cookie). Throws ApiError with a user-facing message; 204 resolves to undefined.
 */
export async function apiSend<T = void>(method: "POST" | "PUT" | "PATCH" | "DELETE", path: string, body?: unknown, lang: Lang = "az", headers: Record<string, string> = {}): Promise<T> {
  try {
    if (!xsrfToken()) await fetch(`${API_ORIGIN}/sanctum/csrf-cookie`, { credentials: "include" });
    const res = await fetch(`${API_URL}${path}`, {
      method,
      credentials: "include",
      headers: { ...headers, Accept: "application/json", "Content-Type": "application/json", "Accept-Language": lang, "X-XSRF-TOKEN": xsrfToken() },
      body: body === undefined ? undefined : JSON.stringify(body),
    });
    return await parse<T>(res, lang);
  } catch (e) {
    throw e instanceof ApiError ? e : new ApiError(GENERIC[lang], 0);
  }
}

export const apiPost = <T = void>(path: string, body: unknown, lang: Lang = "az") => apiSend<T>("POST", path, body, lang);

/** First validation message, or the general one. */
export const errorText = (e: unknown, lang: Lang = "az") =>
  e instanceof ApiError ? (Object.values(e.errors)[0]?.[0] ?? e.message) : GENERIC[lang];

export type City = { id: number; name: string; region: string; popular: boolean };
export type FaqItem = { id: number; question: string; question_short: string | null; answer: string; answer_short: string | null };
export type AccountType = "individual" | "business";
export type Notifications = { sms: boolean; email: boolean; promo: boolean };
/** on_delivery = cash to the courier; pending = card not paid yet; paid; refunded = returned to the wallet. */
export type PaymentStatus = "on_delivery" | "pending" | "paid" | "refunded";
export type Payment = { id: string; purpose: "top_up" | "order"; order: string | null; amount: string; status: "pending" | "succeeded" | "failed"; failure_reason: string | null; paid_at: string | null };
export type Checkout = { id: string; checkout_url: string };
export type WalletTransaction = { id: number; type: "top_up" | "order" | "refund" | "adjustment"; label: string; amount: string; balance_after: string; note: string | null; created_at: string };
export type WalletInfo = { balance: string; currency: "AZN"; transactions: WalletTransaction[] };

/** Sends the browser to the card checkout (today the test provider's /payments/test page). */
export async function payOrder(trackingId: string, lang: Lang = "az"): Promise<void> {
  const checkout = await apiSend<Checkout>("POST", `/orders/${trackingId}/pay`, {}, lang);
  window.location.assign(checkout.checkout_url);
}

export type TeamRole = "admin" | "operator" | "finance";
export type Ability = "orders.read" | "orders.write" | "addresses" | "team" | "api_keys" | "invoices" | "wallet.read" | "wallet.write";
export type Client = {
  id: number; type: AccountType; name: string | null; phone: string; email: string | null; has_password: boolean; notifications: Notifications; created_at: string;
  /** Set for a team member: the business they act for. */
  business: { id: number; name: string | null } | null;
  role: TeamRole | null; abilities: Ability[];
};
export type TeamMember = { id: number; name: string | null; phone: string; role: TeamRole; role_label: string; is_owner: boolean; last_login_at: string | null };
export type ApiKey = { id: number; name: string; hint: string; last_used_at: string | null; created_at: string; token?: string };
export type InvoiceSummary = { number: string; period: string; orders_count: number; total: string; totals_by_method: Record<string, string>; issued_at: string };
export type Invoice = InvoiceSummary & {
  client: { name: string | null; phone: string; email: string | null };
  orders: { tracking_id: string; delivered_at: string | null; from: string | null; to: string; vehicle: string; payment_method: string; total: string }[];
};
export type Address = {
  id: number; label: string | null; address: string; latitude: number | null; longitude: number | null;
  entrance: string | null; floor: string | null; apartment: string | null; contact_name: string | null; contact_phone: string | null; note: string | null;
};

/** POST /quote — the server is the only place prices are calculated. Money comes as "14.20" strings. */
export type QuoteInput = {
  vehicle: "foot" | "moto" | "car" | "truck";
  /** fast: now · scheduled: 4-hour interval (cheaper) · exact: the courier comes at the given time. */
  mode: "fast" | "scheduled" | "exact";
  stops: { address: string }[];
  weight: number;
  extras?: { door_to_door?: boolean; loaders?: number; thermal_bag?: boolean; sms?: boolean };
  declared_value?: number;
  promo?: string;
};
export type Quote = {
  vehicle: string; distance_km: number; total: string; currency: "AZN";
  lines: { code: string; label: string; amount: string }[];
  promo: { code: string; applied: boolean; message: string | null } | null;
};
export type Tariffs = {
  vehicles: { vehicle: QuoteInput["vehicle"]; label: string; base: string; per_km: string; per_stop: string; per_wait_min: string; per_kg: string; free_kg: string; max_kg: string }[];
  extras: { code: string; label: string; price: string }[];
  rules: { scheduled_discount_pct: number; insurance_included_value: string; insurance_rate_pct: number };
};

export type OrderStatus = "searching" | "assigned" | "picked_up" | "delivered" | "cancelled";
export type OrderStop = {
  position: number; kind: "pickup" | "dropoff"; address: string; time_window: string | null; contact_name: string | null;
  contact_phone: string | null; entrance: string | null; note: string | null; cash_amount: string;
  /** Drop-off only: leave the parcel at the door. */
  contactless?: boolean;
};
export type Order = {
  tracking_id: string; status: { code: OrderStatus; label: string }; can_cancel: boolean;
  vehicle: QuoteInput["vehicle"]; mode: QuoteInput["mode"]; weight: string; contents: string | null; declared_value: string;
  fragile?: boolean; oversize?: boolean;
  extras: { door_to_door?: boolean; loaders?: number; thermal_bag?: boolean; sms?: boolean };
  distance_km: number; lines: Quote["lines"]; total: string; currency: "AZN"; payment_method: string;
  payment_status: PaymentStatus; can_pay: boolean;
  stops: OrderStop[]; courier: { name: string | null; car_type: string | null } | null; cancel_reason: string | null;
  created_at: string; assigned_at: string | null; picked_up_at: string | null; delivered_at: string | null; cancelled_at: string | null;
};
/** GET /track/{id}: public tracking; contacts, price, proof and rating only for the signed-in owner. */
export type Tracking = {
  tracking_id: string; is_owner: boolean; status: { code: OrderStatus; label: string }; vehicle: Order["vehicle"];
  steps: { code: OrderStatus; label: string; at: string | null; state: "done" | "current" | "upcoming" | "cancelled" }[];
  eta: { minutes: number; at: string } | null;
  stops: (Pick<OrderStop, "position" | "kind" | "address"> & Partial<Omit<OrderStop, "position" | "kind" | "address">>)[];
  courier: { name: string; car_type: string | null; car_number: string | null; phone: string | null; rating: number | null; deliveries: number } | null;
  delivered: { at: string | null; received_by: string | null; has_photo: boolean } | null;
  cancel_reason: string | null; total: string | null; payment_method: string | null; payment_status: PaymentStatus | null; can_pay: boolean;
  rating: { stars: number; comment: string | null } | null; can_rate: boolean;
};
export type OrderStats = { today: number; today_delivered: number; today_open: number; month: number };
export type Page<T> = { data: T[]; meta: { page: number; per_page: number; total: number; last_page: number } };

/** Paginated GET in the browser: the whole {data, meta} body, not only data. */
export async function apiGetPage<T>(path: string, lang: Lang = "az"): Promise<Page<T>> {
  let res: Response;
  try {
    res = await fetch(`${API_URL}${path}`, { headers: { Accept: "application/json", "Accept-Language": lang }, credentials: "include" });
  } catch {
    throw new ApiError(GENERIC[lang], 0);
  }
  const body = await res.json().catch(() => null);
  if (!res.ok) throw new ApiError(body?.message || GENERIC[lang], res.status, body?.errors ?? {});
  return body as Page<T>;
}

/** Downloads a file the API streams (e.g. the orders CSV) with the session cookie and saves it as `filename`. */
export async function apiDownload(path: string, filename: string, lang: Lang = "az"): Promise<void> {
  let res: Response;
  try {
    res = await fetch(`${API_URL}${path}`, { headers: { Accept: "text/csv, application/json", "Accept-Language": lang }, credentials: "include" });
  } catch {
    throw new ApiError(GENERIC[lang], 0);
  }
  if (!res.ok) {
    const body = await res.json().catch(() => null);
    throw new ApiError(body?.message || GENERIC[lang], res.status, body?.errors ?? {});
  }
  const url = URL.createObjectURL(await res.blob());
  const link = Object.assign(document.createElement("a"), { href: url, download: filename });
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
}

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
