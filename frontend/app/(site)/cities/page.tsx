import Link from "next/link";
import type { Metadata } from "next";
import { Band } from "@/components/ui/Section";
import { PageHero } from "@/components/ui/PageHero";
import { LinkButton } from "@/components/ui/Button";
import { cityHref } from "@/features/cities/cities";
import { loadRegions } from "@/features/cities/api";

export const revalidate = 300;

export const metadata: Metadata = { title: "Çatdırılma şəhərləri — Kuryer.net", description: "Azərbaycanın bütün şəhər və rayonlarına kuryer çatdırılması." };

export default async function CitiesPage() {
  const regions = await loadRegions();
  return (
    <>
      <PageHero
        crumbs={[["Ana səhifə", "/"], ["Şəhərlər"]]}
        eyebrow="BÜTÜN AZƏRBAYCAN ÜZRƏ"
        title={<>Təkcə Bakıda yox.<br />Hər yerdə.</>}
        lead="14 iqtisadi rayon, bütün şəhər və rayonlar. Şəhərinizi seçin — çatdırılma müddətini və xidmətləri görün."
      >
        <LinkButton href="/order" variant="accent" size="lg">Sifariş et&nbsp;&nbsp;↗</LinkButton>
      </PageHero>
      <Band className="lg:py-16">
        <div className="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
          {regions.map((r) => (
            <section key={r.region} className="flex flex-col gap-3 leading-[1.4]">
              <h2 className="text-lg font-bold text-ink">{r.region}</h2>
              <ul className="flex flex-col gap-1.5">
                {r.places.map((p) => (
                  <li key={p}><Link href={cityHref(p)} className="text-[15px] font-medium text-link hover:underline">{p}</Link></li>
                ))}
              </ul>
            </section>
          ))}
        </div>
      </Band>
    </>
  );
}
