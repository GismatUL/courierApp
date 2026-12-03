import Link from "next/link";
import { FigmaIcon } from "@/components/ui/FigmaIcon";
import { Band, H2 } from "@/components/ui/Section";
import { Desk } from "@/components/ui/Responsive";
import { solutionHref } from "@/features/solutions/solutions";

// [icon, desktop title, desktop text, mobile title, mobile text, link]
const CATEGORIES = [
  ["box", "Onlayn mağazalar", "Qapıda ödənişin qəbulu", "Onlayn mağazalar", "Qapıda ödəniş", solutionHref("onlayn-magazalar")],
  ["bag", "Geyim", "Sınaq və geri qaytarma", "Geyim", "Sınaq və qaytarma", solutionHref("geyim")],
  ["food", "Restoranlar", "İsti və vaxtında", "Restoranlar", "İsti və vaxtında", solutionHref("restoranlar")],
  ["doc", "Sənədlər", "İmzadan imzaya", "Sənədlər", "İmzadan imzaya", solutionHref("senedler")],
  ["bag", "Ərzaq", "Termoçanta ilə", "Ərzaq", "Termoçanta ilə", solutionHref("erzaq")],
  ["flower", "Güllər və hədiyyələr", "Xüsusi anlara qayğı", "Güllər və hədiyyələr", "Xüsusi anlar üçün", solutionHref("guller-ve-hediyyeler")],
  ["shield", "Aptek məhsulları", "Diqqətli daşınma", "Aptek", "Diqqətli daşınma", solutionHref("aptek")],
  ["box", "Mebel və iri əşyalar", "1 500 kq-dək yüklər", "Mebel və iri əşyalar", "1 500 kq-dək", solutionHref("mebel-ve-iri-yukler")],
  ["box", "Başqa bir şey?", "Sizin üçün həll tapaq", "Başqa bir şey?", "Bir həll tapaq", "/contacts#lead"],
];

/** Delivery categories 2:20216 / 2:20279 */
export function CategoriesSection() {
  return (
    <Band className="lg:py-[72px]">
      <H2>Siz göndərin.<br className="lg:hidden" /> Biz çatdıraq.</H2>
      <Desk><p className="text-[17px] leading-[1.35] text-muted">Hər bağlama üçün uyğun kuryer və nəqliyyat.</p></Desk>
      <div className="grid grid-cols-2 gap-x-4 gap-y-6 lg:grid-cols-3 lg:items-start lg:gap-x-5 lg:gap-y-8">
        {CATEGORIES.map(([icon, t, d, mt, md, href]) => (
          <Link key={t} href={href} className="flex flex-col gap-4 rounded-[20px] bg-surface p-4 leading-[1.4] transition-colors hover:bg-brand-surface lg:flex-row lg:rounded-3xl lg:p-6">
            <FigmaIcon name={icon} />
            <div className="flex flex-col gap-4 lg:leading-[1.35]">
              <h3 className="text-base font-semibold text-ink lg:text-xl"><span className="lg:hidden">{mt}</span><span className="hidden lg:inline">{t}</span></h3>
              <p className="text-xs text-muted lg:text-sm"><span className="lg:hidden">{md}</span><span className="hidden lg:inline">{d}</span></p>
            </div>
          </Link>
        ))}
      </div>
    </Band>
  );
}
