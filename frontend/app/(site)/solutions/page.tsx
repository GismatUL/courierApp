import Link from "next/link";
import type { Metadata } from "next";
import { Band } from "@/components/ui/Section";
import { PageHero } from "@/components/ui/PageHero";
import { FigmaIcon } from "@/components/ui/FigmaIcon";
import { LinkButton } from "@/components/ui/Button";
import { SOLUTIONS, solutionHref } from "@/features/solutions/solutions";

export const metadata: Metadata = { title: "Həllər — Kuryer.net", description: "Onlayn mağazalar, restoranlar, apteklər və digər bizneslər üçün çatdırılma." };

export default function SolutionsPage() {
  return (
    <>
      <PageHero crumbs={[["Ana səhifə", "/"], ["Həllər"]]} eyebrow="HƏR BAĞLAMA ÜÇÜN" title={<>Siz göndərin.<br />Biz çatdıraq.</>} lead="Sahənizi seçin — uyğun nəqliyyat, xidmətlər və iş qaydası.">
        <LinkButton href="/order" variant="accent" size="lg">Sifariş et&nbsp;&nbsp;↗</LinkButton>
      </PageHero>
      <Band className="lg:py-16">
        <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
          {SOLUTIONS.map((s) => (
            <li key={s.slug}>
              <Link href={solutionHref(s.slug)} className="flex h-full flex-col gap-3 rounded-3xl bg-surface p-6 leading-[1.4] hover:bg-brand-surface">
                <FigmaIcon name={s.icon} />
                <span className="text-xl font-bold text-ink">{s.title}</span>
                <span className="text-sm text-muted">{s.lead}</span>
              </Link>
            </li>
          ))}
        </ul>
      </Band>
    </>
  );
}
