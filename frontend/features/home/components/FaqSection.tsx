import { Faq } from "@/components/ui/Faq";
import { Band, H2 } from "@/components/ui/Section";

type Item = { q: string; a: string };
type MobileItem = { q: string; a?: string };

/** FAQ 2:20227 / 2:20290 */
export function FaqSection({ items, mobileItems }: { items: Item[]; mobileItems: MobileItem[] }) {
  return (
    <Band id="faq" tone="subtle" className="scroll-mt-[112px] lg:scroll-mt-[94px] lg:py-16">
      <H2><span className="lg:hidden">Sualınız var?</span><span className="hidden lg:inline">Sualınız var? Cavabımız hazırdır.</span></H2>
      <Faq items={items} mobileItems={mobileItems} />
    </Band>
  );
}
