import Link from "next/link";
import { Lines } from "@/components/ui/Lines";
import { Band, H2 } from "@/components/ui/Section";
import { Desk } from "@/components/ui/Responsive";
import type { Copy } from "@/lib/texts";
import { cityHref } from "@/features/cities/cities";

const CITY_LINKS = ["Bakı", "Sumqayıt", "Gəncə", "Mingəçevir", "Şirvan", "Lənkəran", "Şəki", "Quba", "Naxçıvan", "Xırdalan", "Qəbələ"];

/** Cities 2:20228 / 2:20291 — the cities marked popular in Sayt məzmunu › Şəhərlər (bundled list while the API is down). */
export function CitiesSection({ t, cities }: { t: Copy; cities: { name: string; slug: string }[] | null }) {
  const links = [
    ...(cities ?? CITY_LINKS.map((name) => ({ name, slug: "" }))).map((c) => ({ label: c.name, href: c.slug ? `/cities/${c.slug}` : cityHref(c.name) })),
    { label: "Digər şəhərlər", href: "/cities" },
  ];
  const lead = t.s("home_cities_lead", "Şəhərinizi seçin, uyğun xidməti və çatdırılma vaxtını görün.");
  return (
    <Band className="leading-[1.4] lg:py-16">
      <H2><Lines breaks="mobile" text={t.s("home_cities_title", "Təkcə Bakıda yox.\nHər yerdə.")} /></H2>
      {lead && <Desk><p className="text-[17px] text-muted">{lead}</p></Desk>}
      <ul className="grid grid-cols-2 gap-x-4 gap-y-6 lg:grid-cols-4 lg:gap-x-6 lg:gap-y-8">
        {links.map((c) => (
          <li key={c.href}>
            <Link href={c.href} className="whitespace-pre text-base font-semibold text-link lg:text-lg">
              <span className="lg:hidden">{`${c.label} ↗`}</span>
              <span className="hidden lg:inline">{`${c.label}  ↗`}</span>
            </Link>
          </li>
        ))}
      </ul>
    </Band>
  );
}
