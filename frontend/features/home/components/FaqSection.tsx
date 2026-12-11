import { Faq } from "@/components/ui/Faq";
import { Band, H2 } from "@/components/ui/Section";
import type { Copy } from "@/lib/texts";

type Item = { q: string; a: string };
type MobileItem = { q: string; a?: string };

/** FAQ 2:20227 / 2:20290 — questions from Sayt məzmunu › FAQ. */
export function FaqSection({ t, items, mobileItems }: { t: Copy; items: Item[]; mobileItems: MobileItem[] }) {
  if (!items.length) return null;
  return (
    <Band id="faq" tone="subtle" className="scroll-mt-[112px] lg:scroll-mt-[94px] lg:py-16">
      <H2>
        <span className="lg:hidden">{t.s("home_faq_title_m", "Sualınız var?")}</span>
        <span className="hidden lg:inline">{t.s("home_faq_title", "Sualınız var? Cavabımız hazırdır.")}</span>
      </H2>
      <Faq items={items} mobileItems={mobileItems} />
    </Band>
  );
}
