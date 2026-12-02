/**
 * Company contacts and outside links in one place. Store, messenger and social URLs come from env
 * (NEXT_PUBLIC_*; see .env.example) so they can be set without code changes; until then they point to the
 * contacts page instead of a dead "#".
 */
const env = (v: string | undefined, fallback: string) => (v && v.trim() ? v.trim() : fallback);

export const SUPPORT = {
  phone: "(+994 12) 400 00 00",
  phoneHref: "tel:+994124000000",
  email: "info@kuryer.net",
  businessEmail: "biznes@kuryer.net",
  hours: "09:00–19:00",
  // Placeholder legal details: replace with the company's real ones.
  company: "«Kuryer.net» MMC",
  taxId: "VÖEN 0000000000",
  address: "Bakı şəhəri, Nizami küçəsi 203 (nümunə ünvan)",
};

export const LINKS = {
  appStore: env(process.env.NEXT_PUBLIC_APP_STORE_URL, "/contacts#app"),
  googlePlay: env(process.env.NEXT_PUBLIC_GOOGLE_PLAY_URL, "/contacts#app"),
  telegram: env(process.env.NEXT_PUBLIC_TELEGRAM_URL, "/contacts#messengers"),
  whatsapp: env(process.env.NEXT_PUBLIC_WHATSAPP_URL, "https://wa.me/994124000000"),
  instagram: env(process.env.NEXT_PUBLIC_INSTAGRAM_URL, "/contacts#messengers"),
  facebook: env(process.env.NEXT_PUBLIC_FACEBOOK_URL, "/contacts#messengers"),
  tiktok: env(process.env.NEXT_PUBLIC_TIKTOK_URL, "/contacts#messengers"),
};

export const SOCIAL: { name: "Instagram" | "Facebook" | "Telegram" | "WhatsApp" | "TikTok"; href: string }[] = [
  { name: "Instagram", href: LINKS.instagram },
  { name: "Facebook", href: LINKS.facebook },
  { name: "Telegram", href: LINKS.telegram },
  { name: "WhatsApp", href: LINKS.whatsapp },
  { name: "TikTok", href: LINKS.tiktok },
];

/** Outside links open in a new tab; internal ones stay in the site. */
export const external = (href: string) => (/^https?:\/\//.test(href) ? { target: "_blank", rel: "noopener noreferrer" } : {});
