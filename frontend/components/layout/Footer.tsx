import Link from "next/link";
import { StoreBadges } from "@/components/ui/Illustrations";
import { Container } from "@/components/ui/Container";
import { Logo } from "@/components/layout/Logo";
import { DEFAULT_SITE, external, type Links, type Site } from "@/lib/site";

const columns = (links: Links): { title: string; links: [string, string][] }[] => [
  { title: "Xidmətlər", links: [["Biznes üçün", "/business"], ["Hüquqi şəxslər", "/for-legals"], ["Tariflər", "/pricing"], ["İnteqrasiyalar", "/integrations"], ["API", "/developers"], ["Kuryer ol", "/courier"]] },
  { title: "Şirkət", links: [["Haqqımızda", "/about"], ["Həllər", "/solutions"], ["Şəhərlər", "/cities"], ["Sifarişi izlə", "/tracking"], ["Əlaqə", "/contacts"], ["FAQ", "/#faq"]] },
  { title: "Faydalı", links: [["İstifadə şərtləri", "/terms"], ["Məxfilik siyasəti", "/privacy"], ["Şəxsi məlumatlar", "/consent"], ["App Store ↗", links.appStore], ["Google Play ↗", links.googlePlay]] },
];
const MOBILE_COLS: [string, string][][] = [
  [["Biznes üçün", "/business"], ["Hüquqi şəxslər", "/for-legals"], ["API", "/developers"], ["Tariflər", "/pricing"], ["Kuryer ol", "/courier"], ["FAQ", "/#faq"]],
  [["Haqqımızda", "/about"], ["Həllər", "/solutions"], ["Şəhərlər", "/cities"], ["Sifarişi izlə", "/tracking"], ["Əlaqə", "/contacts"], ["Şərtlər", "/terms"], ["Məxfilik", "/privacy"]],
];

/** Internal routes go through next/link, outside URLs open in a new tab. */
function FooterLink({ href, children }: { href: string; children: string }) {
  return /^https?:/.test(href)
    ? <a href={href} {...external(href)} className="hover:text-white">{children}</a>
    : <Link href={href} className="hover:text-white">{children}</Link>;
}

function SocialIcons({ social }: { social: Site["social"] }) {
  return (
    <div className="flex gap-5">
      {social.map((s) => (
        <a key={s.name} href={s.href} {...external(s.href)} aria-label={s.name}>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={`/figma/social/${s.name.toLowerCase()}.svg`} alt="" width={24} height={24} />
        </a>
      ))}
    </div>
  );
}

/** Figma "Footer / Desktop" (2:21006): background/dark, px 64, py 56, gap 32. */
export function Footer({ site = DEFAULT_SITE }: { site?: Site }) {
  const { support, links, social } = site;
  const cols = columns(links);
  return (
    <footer className="bg-night text-white">
      {/* Mobile — Figma 2:20293: px 20, py 40, gap 24 */}
      <Container className="flex flex-col gap-6 py-10 leading-[1.4] lg:hidden">
        <Logo className="w-[174px]" />
        <p className="text-[15px] text-[#B9C5D7]">Azərbaycan boyu, qapıdan qapıya.</p>
        <p className="text-[15px] font-medium">Dəstək 24/7<br /><a href={support.phoneHref}>{support.phone}</a><br /><a href={`mailto:${support.email}`}>{support.email}</a></p>
        <div className="grid grid-cols-2 gap-4 text-sm text-[#B9C5D7]">
          {MOBILE_COLS.map((col, i) => (
            <ul key={i}>{col.map(([l, href]) => <li key={l}><FooterLink href={href}>{l}</FooterLink></li>)}</ul>
          ))}
        </div>
        <p className="text-[13px] font-medium">Instagram / Facebook / Telegram<br />WhatsApp / TikTok</p>
        <p className="whitespace-pre text-sm font-medium">{"  App Store        ▷ Google Play"}</p>
        <StoreBadges links={links} className="flex-col gap-6" />
        <SocialIcons social={social} />
        <p className="text-[11px] text-[#B9C5D7]">© 2026 Kuryer.net<br />{support.email}<br />{support.phone}<br />İş saatları: {support.hours}</p>
      </Container>

      {/* Desktop — Figma 2:21006 */}
      <Container className="hidden flex-col gap-8 py-14 lg:flex">
        <div className="grid gap-10 leading-[1.4] md:grid-cols-2 lg:grid-cols-[390fr_267fr_267fr_267fr]">
          <div className="flex flex-col gap-4">
            <Logo className="w-[174px]" />
            <p className="text-[15px] text-[#B9C5D7]">Azərbaycan boyu, qapıdan qapıya.</p>
            <p className="text-[15px] font-medium">
              Dəstək: {support.hours}<br />
              <a href={support.phoneHref}>{support.phone}</a><br />
              <a href={`mailto:${support.email}`}>{support.email}</a>
            </p>
          </div>
          {cols.map((c) => (
            <div key={c.title} className="flex flex-col gap-4">
              <h3 className="text-[17px] font-bold">{c.title}</h3>
              <ul className="text-sm text-[#B9C5D7]">
                {c.links.map(([l, href]) => <li key={l}><FooterLink href={href}>{l}</FooterLink></li>)}
              </ul>
            </div>
          ))}
        </div>
        <p className="whitespace-pre-wrap text-sm font-medium leading-[1.4]">
          {social.map((s, i) => <span key={s.name}>{i > 0 && "   /   "}<a href={s.href} {...external(s.href)} className="hover:text-[#FF9EA2]">{s.name}</a></span>)}
        </p>
        {/* Copyright on the left, store badges on the right of the same row (changed on request from the frame's stacked layout). */}
        <div className="flex items-center justify-between gap-8">
          <p className="whitespace-pre-wrap text-xs leading-[1.4] text-[#B9C5D7]">
            {`© 2026 Kuryer.net  ·  ${support.email}  ·  ${support.phone}`}<br />
            İş saatları: {support.hours}
          </p>
          <StoreBadges links={links} className="shrink-0 flex-nowrap" />
        </div>
        <div className="flex gap-5">
          {social.map((s) => (
            <a key={s.name} href={s.href} {...external(s.href)} aria-label={s.name}>
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={`/figma/social/${s.name.toLowerCase()}.svg`} alt="" width={24} height={24} />
            </a>
          ))}
        </div>
      </Container>
    </footer>
  );
}
