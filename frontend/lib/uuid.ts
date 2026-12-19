/**
 * crypto.randomUUID() exists only in secure contexts (HTTPS or localhost). The site may be opened over plain
 * HTTP (e.g. a test server by IP), where calling it throws; getRandomValues works everywhere.
 */
export function uuid(): string {
  const c = globalThis.crypto;
  if (typeof c?.randomUUID === "function") {
    try {
      return c.randomUUID();
    } catch {}
  }
  const b = new Uint8Array(16);
  if (typeof c?.getRandomValues === "function") c.getRandomValues(b);
  else for (let i = 0; i < 16; i++) b[i] = Math.floor(Math.random() * 256);
  b[6] = (b[6] & 0x0f) | 0x40; // version 4
  b[8] = (b[8] & 0x3f) | 0x80; // RFC 4122 variant
  const h = Array.from(b, (x) => x.toString(16).padStart(2, "0")).join("");
  return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
}

/** Azerbaijani mobile numbers as the API accepts them: +994XXXXXXXXX, 994…, 0XX… or 9 digits. */
export function isAzPhone(value: string): boolean {
  const d = value.replace(/\D+/g, "");
  return (d.length === 12 && d.startsWith("994")) || (d.length === 10 && d.startsWith("0")) || d.length === 9;
}
