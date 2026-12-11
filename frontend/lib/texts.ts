import { apiGet } from "@/lib/api/client";

/**
 * Texts of the marketing pages, edited in the admin (Sayt məzmunu › Səhifə mətnləri) and read from GET /texts.
 * Line and text fields are strings (a text may hold "\n"), list fields are rows of cells. Every call site passes the
 * original copy as its fallback, used while the API can't be reached (e.g. at build time); an empty value saved in
 * the admin stays empty, so the page hides that text.
 */
export type Texts = Record<string, string | string[][]>;

/** Server components: the texts (cached 5 min, one request per render); {} while the API is down. */
export async function loadTexts(): Promise<Texts> {
  try {
    return await apiGet<Texts>("/texts");
  } catch {
    return {};
  }
}

export type Copy = {
  /** A line or text field. */
  s: (key: string, fallback: string) => string;
  /** A list field: rows of cells, padded with "" so destructuring is safe. */
  rows: (key: string, fallback: string[][], cells?: number) => string[][];
  /** A list field of single items. */
  list: (key: string, fallback: string[]) => string[];
};

/** Accessors over loaded texts (works in server and client components). */
export function copy(texts: Texts): Copy {
  const rows: Copy["rows"] = (key, fallback, cells = 0) => {
    const v = texts[key];
    const r = Array.isArray(v) ? v : fallback;
    return r.map((row) => (row.length >= cells ? row : [...row, ...Array<string>(cells - row.length).fill("")]));
  };
  return {
    s: (key, fallback) => {
      const v = texts[key];
      return typeof v === "string" ? v : fallback;
    },
    rows,
    list: (key, fallback) => rows(key, fallback.map((x) => [x])).map((r) => r[0]).filter(Boolean),
  };
}

/** Replaces {name} placeholders. */
export const fill = (text: string, vars: Record<string, string | number>) =>
  text.replace(/\{(\w+)\}/g, (m, k: string) => (k in vars ? String(vars[k]) : m));

/** A list cell as a number ("5,5" and "5.5" both work); NaN when it is not one. */
export const toNumber = (cell: string) => Number(cell.replace(/\s/g, "").replace(",", "."));
