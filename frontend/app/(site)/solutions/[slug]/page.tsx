import Link from "next/link";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Band, H2 } from "@/components/ui/Section";
import { BusinessLeadSection } from "@/features/business/components/BusinessLeadSection";
import { Card } from "@/components/ui/Card";
import { IntegrationsSection } from "@/features/business/components/IntegrationsSection";
import { PageHero } from "@/components/ui/PageHero";
import { FigmaIcon } from "@/components/ui/FigmaIcon";
import { LinkButton } from "@/components/ui/Button";
import { solutionHref } from "@/features/solutions/solutions";
import { loadSolutions } from "@/features/solutions/api";

// Re-read every 5 minutes; a page added in the admin later is rendered on its first visit.
export const revalidate = 300;

/* Industry landing page (dostavista.ru /business/dostavista-dlya-internet-magazinov, /cafedelivery, … equivalents). */

type Props = { params: { slug: string } };

export async function generateStaticParams() {
  return (await loadSolutions()).map((s) => ({ slug: s.slug }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const s = (await loadSolutions()).find((x) => x.slug === params.slug);
  return s ? { title: `${s.title} üçün çatdırılma — Kuryer.net`, description: s.lead } : {};
}

export default async function SolutionPage({ params }: Props) {
  const solutions = await loadSolutions();
  const s = solutions.find((x) => x.slug === params.slug);
  if (!s) notFound();
  const others = solutions.filter((x) => x.slug !== s.slug);
  return (
    <>
      <PageHero
        crumbs={[["Ana səhifə", "/"], ["Həllər", "/solutions"], [s.title]]}
        eyebrow={s.short.toLocaleUpperCase("az")}
        title={<>{s.title} üçün<br />kuryer çatdırılması</>}
        lead={s.lead}
        aside={
          <Card tone="brand" className="gap-4">
            <FigmaIcon name={s.icon} size={40} />
            <p className="text-sm font-semibold text-muted">Tövsiyə olunan nəqliyyat</p>
            <p className="text-[23px] font-bold text-ink">{s.vehicle}</p>
            <p className="text-sm font-semibold text-muted">Sifarişdə seçin</p>
            {s.extras.map((x) => <p key={x} className="whitespace-pre text-[15px] font-medium text-ink">{`✓  ${x}`}</p>)}
          </Card>
        }
      >
        <div className="flex flex-wrap gap-3">
          <LinkButton href="/order" variant="accent" size="lg">Sifariş et&nbsp;&nbsp;↗</LinkButton>
          {s.business && <LinkButton href="#lead" variant="soft" size="lg">Biznes təklifi al</LinkButton>}
        </div>
      </PageHero>

      <Band className="lg:py-16">
        <H2>Nə təklif edirik?</H2>
        <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4 lg:gap-5">
          {s.points.map(([t, d]) => (
            <Card key={t}>
              <h3 className="text-xl font-bold text-ink">{t}</h3>
              <p className="text-[15px] text-muted">{d}</p>
            </Card>
          ))}
        </div>
      </Band>

      {s.business && <IntegrationsSection />}

      <Band tone="subtle" className="lg:py-12">
        <h2 className="text-[26px] font-bold text-ink">Digər sahələr</h2>
        <ul className="flex flex-wrap gap-3">
          {others.map((o) => (
            <li key={o.slug}><Link href={solutionHref(o.slug)} className="block rounded-xl bg-card px-4 py-3 text-sm font-semibold text-ink hover:text-link">{o.title}</Link></li>
          ))}
        </ul>
      </Band>

      <div id="lead" className="scroll-mt-[112px] lg:scroll-mt-[94px]">
        <BusinessLeadSection />
      </div>
    </>
  );
}
