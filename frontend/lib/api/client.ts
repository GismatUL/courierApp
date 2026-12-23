/**
 * Client for the Kuryer.net API (backend/, Laravel, /api/v1).
 * Browser requests carry the Sanctum session cookie, so every state-changing request first fetches
 * /sanctum/csrf-cookie and echoes the XSRF-TOKEN cookie back in the X-XSRF-TOKEN header.
 * In production the API must be on a sibling subdomain (api.kuryer.net) with SESSION_DOMAIN=.kuryer.net
 * so this page can read that cookie.
 */
import type { Lang } from "@/lib/i18n";
import type { Page } from "@/lib/api/types";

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

async function parseBody<B>(res: Response, lang: Lang): Promise<B> {
  const body = await res.json().catch(() => null);
  if (!res.ok) throw new ApiError(body?.message || GENERIC[lang], res.status, body?.errors ?? {});
  return body as B;
}

const parse = async <T>(res: Response, lang: Lang): Promise<T> => (await parseBody<{ data: T } | null>(res, lang))?.data as T;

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
export const apiSend = async <T = void>(method: Method, path: string, body?: unknown, lang: Lang = "az", headers: Record<string, string> = {}): Promise<T> =>
  (await apiSendFull<{ data: T } | null>(method, path, body, lang, headers))?.data as T;

type Method = "POST" | "PUT" | "PATCH" | "DELETE";

/** apiSend that returns the whole body, for answers with a "meta". */
export async function apiSendFull<B>(method: Method, path: string, body?: unknown, lang: Lang = "az", headers: Record<string, string> = {}): Promise<B> {
  try {
    if (!xsrfToken()) await fetch(`${API_ORIGIN}/sanctum/csrf-cookie`, { credentials: "include" });
    const res = await fetch(`${API_URL}${path}`, {
      method,
      credentials: "include",
      headers: { ...headers, Accept: "application/json", "Content-Type": "application/json", "Accept-Language": lang, "X-XSRF-TOKEN": xsrfToken() },
      body: body === undefined ? undefined : JSON.stringify(body),
    });
    return await parseBody<B>(res, lang);
  } catch (e) {
    throw e instanceof ApiError ? e : new ApiError(GENERIC[lang], 0);
  }
}

export const apiPost = <T = void>(path: string, body: unknown, lang: Lang = "az") => apiSend<T>("POST", path, body, lang);

/** First validation message, or the general one. */
export const errorText = (e: unknown, lang: Lang = "az") =>
  e instanceof ApiError ? (Object.values(e.errors)[0]?.[0] ?? e.message) : GENERIC[lang];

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
