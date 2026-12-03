import Link from "next/link";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { PriceCalculator } from "@/features/pricing/components/PriceCalculator";
import { Band, H2 } from "@/components/ui/Section";
import { BusinessLeadSection } from "@/features/business/components/BusinessLeadSection";
import { Card } from "@/components/ui/Card";
import { PageHero } from "@/components/ui/PageHero";
import { FigmaIcon } from "@/components/ui/FigmaIcon";
import { LinkButton } from "@/components/ui/Button";
import { cityHref } from "@/features/cities/cities";
import { loadCityPage, loadCitySlugs } from "@/features/cities/api";
import { solutionHref } from "@/features/solutions/solutions";
import { loadSolutions } from "@/features/solutions/api";
import { VEHICLES, type Vehicle } from "@/features/pricing/vehicles";

/* City landing page (dostavista.ru /spb, /ekt, … equivalents), one per active city in the admin.
   Content is re-read every 5 minutes; a city added later is rendered on its first visit. */

export const revalidate = 300;

type Props = { params: { slug: string } };

export async function generateStaticParams() {
  return (await loadCitySlugs()).map((slug) => ({ slug }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const city = await loadCityPage(params.slug);
  if (!city) return {};
  return {
    title: `Kuryer çatdırılması ${city.name} — Kuryer.net`,
    description: `${city.name}: sənəd, bağlama və yük çatdırılması. ${city.speed}. Qiyməti onlayn hesablayın.`,
  };
}

export default async function CityPage({ params }: Props) {
  const [city, solutions] = await Promise.all([loadCityPage(params.slug), loadSolutions()]);
  if (!city) notFound();
  const facts = [
    ["clock", "Çatdırılma müddəti", city.speed, city.speedNote],
    ["car", "Nəqliyyat", city.vehicles, "Bağlamaya uyğun nəqliyyatı sifarişdə seçin."],
    ["money", "Ödəniş", "Nağd, kart, balans", "Hüquqi şəxslər üçün bank köçürməsi və aylıq hesab-faktura."],
  ];
  return (
    <>
      <PageHero
        crumbs={[["Ana səhifə", "/"], ["Şəhərlər", "/cities"], [city.name]]}
        eyebrow={`${city.region.toLocaleUpperCase("az")} · KURYER XİDMƏTİ`}
        title={<>Kuryer çatdırılması —<br />{city.name}</>}
        lead={`${city.name} daxilində və buradan Azərbaycanın istənilən yerinə: sənədlər, bağlamalar, ərzaq, mebel. Qiymət sifarişdən əvvəl məlumdur.`}
        aside={<PriceCalculator />}
      >
        <div className="flex flex-wrap gap-3">
          <LinkButton href="/order" variant="accent" size="lg">Sifariş et&nbsp;&nbsp;↗</LinkButton>
          <LinkButton href="/pricing" variant="soft" size="lg">Tariflər</LinkButton>
        </div>
      </PageHero>

      <Band className="lg:py-16">
        <div className="grid gap-6 lg:grid-cols-3 lg:gap-5">
          {facts.map(([icon, t, v, d]) => (
            <Card key={t}>
              <FigmaIcon name={icon} />
              <p className="text-sm font-semibold text-muted">{t}</p>
              <p className="text-[23px] font-bold text-ink">{v}</p>
              <p className="text-[15px] text-muted">{d}</p>
            </Card>
          ))}
        </div>
      </Band>

      <Band tone="subtle" className="lg:py-16">
        <H2>Nə ilə çatdıraq?</H2>
        <div className="grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-5">
          {(Object.keys(VEHICLES) as Vehicle[]).map((v) => (
            <Card key={v} tone="white">
              <FigmaIcon name={v} />
              <h3 className="text-lg font-bold text-ink">{VEHICLES[v].label}</h3>
              <p className="text-sm text-muted">{VEHICLES[v].capacity}</p>
            </Card>
          ))}
        </div>
      </Band>

      <Band className="lg:py-16">
        <H2>{city.name} üçün həllər</H2>
        <ul className="grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-5">
          {solutions.map((s) => (
            <li key={s.slug}>
              <Link href={solutionHref(s.slug)} className="flex h-full flex-col gap-2 rounded-[20px] bg-surface p-5 leading-[1.4] hover:bg-brand-surface">
                <FigmaIcon name={s.icon} />
                <span className="text-base font-semibold text-ink">{s.title}</span>
                <span className="text-xs text-muted">{s.short}</span>
              </Link>
            </li>
          ))}
        </ul>
        {city.neighbours.length > 0 && (
          <p className="text-[15px] text-muted">
            Yaxınlıqdakı şəhərlər:{" "}
            {city.neighbours.map((n, i) => (
              <span key={n}>{i > 0 && " · "}<Link href={cityHref(n)} className="font-semibold text-link">{n}</Link></span>
            ))}
            {" · "}<Link href="/cities" className="font-semibold text-link">Bütün şəhərlər</Link>
          </p>
        )}
      </Band>

      <BusinessLeadSection />
    </>
  );
}
