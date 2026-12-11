import Link from "next/link";
import { FigmaIcon } from "@/components/ui/FigmaIcon";
import { Lines } from "@/components/ui/Lines";
import { Band, H2 } from "@/components/ui/Section";
import { Desk } from "@/components/ui/Responsive";
import type { Copy } from "@/lib/texts";
import { solutionHref, type Solution } from "@/features/solutions/solutions";

/** Delivery categories 2:20216 / 2:20279: the industry pages (Sayt məzmunu › Həllər) and a closing "anything else" card. */
export function CategoriesSection({ t, solutions }: { t: Copy; solutions: Solution[] }) {
  const [otherTitle, otherText] = t.rows("home_categories_other", [["Başqa bir şey?", "Sizin üçün həll tapaq"]], 2)[0] ?? ["", ""];
  const cards = [
    ...solutions.map((s) => ({ icon: s.icon, title: s.title, text: s.short, href: solutionHref(s.slug) })),
    ...(otherTitle ? [{ icon: "box", title: otherTitle, text: otherText, href: "/contacts#lead" }] : []),
  ];
  const lead = t.s("home_categories_lead", "Hər bağlama üçün uyğun kuryer və nəqliyyat.");
  return (
    <Band className="lg:py-[72px]">
      <H2><Lines breaks="mobile" text={t.s("home_categories_title", "Siz göndərin.\nBiz çatdıraq.")} /></H2>
      {lead && <Desk><p className="text-[17px] leading-[1.35] text-muted">{lead}</p></Desk>}
      <div className="grid grid-cols-2 gap-x-4 gap-y-6 lg:grid-cols-3 lg:items-start lg:gap-x-5 lg:gap-y-8">
        {cards.map((c) => (
          <Link key={c.href + c.title} href={c.href} className="flex flex-col gap-4 rounded-[20px] bg-surface p-4 leading-[1.4] transition-colors hover:bg-brand-surface lg:flex-row lg:rounded-3xl lg:p-6">
            <FigmaIcon name={c.icon} />
            <div className="flex flex-col gap-4 lg:leading-[1.35]">
              <h3 className="text-base font-semibold text-ink lg:text-xl">{c.title}</h3>
              <p className="text-xs text-muted lg:text-sm">{c.text}</p>
            </div>
          </Link>
        ))}
      </div>
    </Band>
  );
}
