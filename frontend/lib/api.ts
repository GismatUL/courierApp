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

/** GET a public resource. On the server it is cached for `revalidate` seconds (Next fetch cache). */
export async function apiGet<T>(path: string, { lang = "az", revalidate = 300 }: { lang?: Lang; revalidate?: number } = {}): Promise<T> {
  const res = await fetch(`${API_URL}${path}`, {
    headers: { Accept: "application/json", "Accept-Language": lang },
    credentials: "include",
    next: { revalidate },
  });
  return parse<T>(res, lang);
}

function xsrfToken(): string {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : "";
}

/** POST from the browser with the session cookie and CSRF token. Throws ApiError (message is user-facing). */
export async function apiPost<T>(path: string, body: unknown, lang: Lang = "az"): Promise<T> {
  try {
    await fetch(`${API_ORIGIN}/sanctum/csrf-cookie`, { credentials: "include" });
    const res = await fetch(`${API_URL}${path}`, {
      method: "POST",
      credentials: "include",
      headers: { Accept: "application/json", "Content-Type": "application/json", "Accept-Language": lang, "X-XSRF-TOKEN": xsrfToken() },
      body: JSON.stringify(body),
    });
    return await parse<T>(res, lang);
  } catch (e) {
    throw e instanceof ApiError ? e : new ApiError(GENERIC[lang], 0);
  }
}

/** First validation message, or the general one. */
export const errorText = (e: unknown, lang: Lang = "az") =>
  e instanceof ApiError ? (Object.values(e.errors)[0]?.[0] ?? e.message) : GENERIC[lang];

export type City = { id: number; name: string; region: string; popular: boolean };
export type FaqItem = { id: number; question: string; question_short: string | null; answer: string; answer_short: string | null };
