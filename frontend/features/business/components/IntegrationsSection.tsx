import Link from "next/link";
import { Lines } from "@/components/ui/Lines";
import { Band, H2 } from "@/components/ui/Section";
import { copy, loadTexts } from "@/lib/texts";

// [mark, title, text, link label, href]
const INTEGRATIONS = [
  ["{ }", "API inteqrasiyası", "Sifarişləri və statusları mövcud sisteminizdən idarə edin.", "API sənədləri", "/developers"],
  ["↔", "E-ticarət plaginləri", "WooCommerce, OpenCart, Shopify və fərdi həllər.", "İnteqrasiyaları gör", "/integrations"],
  ["↗", "Sayt və tətbiq", "İstənilən cihazdan, əlavə quraşdırma olmadan sifariş.", "Sifariş yarat", "/order"],
];

/** Figma "Integrations" (home 2:20224 / mobile 2:20287, business 2:20246). Texts: Səhifə mətnləri › Ümumi bloklar. */
export async function IntegrationsSection() {
  const t = copy(await loadTexts());
  const cards = t.rows("integrations_cards", INTEGRATIONS, 5);
  if (!cards.length) return null;
  return (
    <Band className="leading-[1.4] lg:py-[72px]">
      <H2><Lines breaks="mobile" text={t.s("integrations_title", "Sizin sisteminizlə\nbir addımda.")} /></H2>
      <div className="grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-5">
        {cards.map(([mark, title, text, label, href]) => (
          <div key={title} className="flex flex-col gap-4 rounded-[20px] bg-surface p-5 lg:rounded-3xl lg:p-6">
            {mark && <p className="hidden text-[30px] font-bold text-link lg:block">{mark}</p>}
            <h3 className="text-[23px] font-bold text-ink">{title}</h3>
            <p className="text-[15px] text-muted lg:text-base">{text}</p>
            {label && href && <Link href={href} className="text-sm font-semibold text-link">{label}&nbsp;&nbsp;↗</Link>}
          </div>
        ))}
      </div>
    </Band>
  );
}
