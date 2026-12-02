import { apiGet } from "@/lib/api/client";
import type { SiteInfo } from "@/lib/api/types";

/**
 * Company contacts and outside links, managed in the admin (Sayt › Əlaqə və linklər) and read from
 * GET /site by loadSite(). DEFAULT_SITE is the fallback while the API is down; a link left empty in the
 * admin points to the contacts page instead of a dead "#".
 */
export type Support = {
  phone: string; phoneHref: string; email: string; businessEmail: string; hours: string;
  company: string; taxId: string; address: string;
};
export type Links = { appStore: string; googlePlay: string; telegram: string; whatsapp: string; instagram: string; facebook: string; tiktok: string };
export type SocialName = "Instagram" | "Facebook" | "Telegram" | "WhatsApp" | "TikTok";
export type Site = { support: Support; links: Links; social: { name: SocialName; href: string }[] };

const FALLBACK_LINKS: Links = {
  appStore: "/contacts#app",
  googlePlay: "/contacts#app",
  telegram: "/contacts#messengers",
  whatsapp: "/contacts#messengers",
  instagram: "/contacts#messengers",
  facebook: "/contacts#messengers",
  tiktok: "/contacts#messengers",
};

const social = (l: Links): Site["social"] => [
  { name: "Instagram", href: l.instagram },
  { name: "Facebook", href: l.facebook },
  { name: "Telegram", href: l.telegram },
  { name: "WhatsApp", href: l.whatsapp },
  { name: "TikTok", href: l.tiktok },
];

const defaultLinks: Links = { ...FALLBACK_LINKS, whatsapp: "https://wa.me/994124000000" };

export const DEFAULT_SITE: Site = {
  support: {
    phone: "(+994 12) 400 00 00",
    phoneHref: "tel:+994124000000",
    email: "info@kuryer.net",
    businessEmail: "biznes@kuryer.net",
    hours: "09:00–19:00",
    company: "«Kuryer.net» MMC",
    taxId: "VÖEN 0000000000",
    address: "Bakı şəhəri, Nizami küçəsi 203 (nümunə ünvan)",
  },
  links: defaultLinks,
  social: social(defaultLinks),
};

/** Server components: the site's contacts (cached 5 min, shared by every component of a render). */
export async function loadSite(): Promise<Site> {
  try {
    const s = await apiGet<SiteInfo>("/site");
    const d = DEFAULT_SITE.support;
    const links: Links = {
      appStore: s.links.app_store ?? FALLBACK_LINKS.appStore,
      googlePlay: s.links.google_play ?? FALLBACK_LINKS.googlePlay,
      telegram: s.links.telegram ?? FALLBACK_LINKS.telegram,
      whatsapp: s.links.whatsapp ?? FALLBACK_LINKS.whatsapp,
      instagram: s.links.instagram ?? FALLBACK_LINKS.instagram,
      facebook: s.links.facebook ?? FALLBACK_LINKS.facebook,
      tiktok: s.links.tiktok ?? FALLBACK_LINKS.tiktok,
    };
    return {
      support: {
        phone: s.phone || d.phone,
        phoneHref: s.phone_href || d.phoneHref,
        email: s.email || d.email,
        businessEmail: s.business_email || d.businessEmail,
        hours: s.hours || d.hours,
        company: s.company || d.company,
        taxId: s.tax_id || d.taxId,
        address: s.address || d.address,
      },
      links,
      social: social(links),
    };
  } catch {
    return DEFAULT_SITE;
  }
}

/** Outside links open in a new tab; internal ones stay in the site. */
export const external = (href: string) => (/^https?:\/\//.test(href) ? { target: "_blank", rel: "noopener noreferrer" } : {});
