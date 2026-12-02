import Link from "next/link";
import { PageHero } from "@/components/ui/PageHero";
import { Container } from "@/components/ui/Container";
import { SUPPORT } from "@/lib/site";

export type LegalSection = { id: string; title: string; paragraphs: string[] };

/** Terms / privacy / consent pages: hero, table of contents, numbered sections. */
export function LegalPage({ title, lead, updated, sections }: { title: string; lead: string; updated: string; sections: LegalSection[] }) {
  return (
    <>
      <PageHero crumbs={[["Ana səhifə", "/"], [title]]} title={title} lead={lead}>
        <p className="text-[13px] text-muted">Son yenilənmə: {updated} · {SUPPORT.company}, {SUPPORT.taxId}</p>
      </PageHero>
      <section className="bg-card">
        <Container className="flex flex-col gap-10 py-10 leading-[1.6] lg:flex-row lg:items-start lg:gap-14 lg:py-16">
          <nav aria-label="Bölmələr" className="flex flex-col gap-2 rounded-3xl bg-surface p-6 text-sm lg:sticky lg:top-[118px] lg:w-[320px] lg:shrink-0">
            {sections.map((s, i) => (
              <a key={s.id} href={`#${s.id}`} className="font-medium text-muted hover:text-link">{`${i + 1}. ${s.title}`}</a>
            ))}
            <span className="mt-2 border-t border-line pt-3 text-muted">
              Digər sənədlər: <Link href="/terms" className="text-link">Şərtlər</Link> · <Link href="/privacy" className="text-link">Məxfilik</Link> · <Link href="/consent" className="text-link">Razılıq</Link>
            </span>
          </nav>
          <div className="flex min-w-0 max-w-[800px] flex-col gap-10">
            {sections.map((s, i) => (
              <article key={s.id} id={s.id} className="flex scroll-mt-[118px] flex-col gap-3">
                <h2 className="text-2xl font-bold text-ink">{`${i + 1}. ${s.title}`}</h2>
                {s.paragraphs.map((p, j) => <p key={j} className="text-[15px] text-ink">{p}</p>)}
              </article>
            ))}
            <p className="rounded-2xl bg-amber-surface p-4 text-[13px] text-ink">
              Bu mətn şablondur: dərc etməzdən əvvəl şirkətin hüquqşünası ilə yoxlayın və rekvizitləri, məbləğləri, müddətləri dəqiqləşdirin.
            </p>
          </div>
        </Container>
      </section>
    </>
  );
}
