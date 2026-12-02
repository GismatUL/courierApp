import type { ReactNode } from "react";
import Link from "next/link";
import { Container } from "@/components/ui/Container";
import { Eyebrow } from "@/components/ui/Section";

/** Hero of the secondary pages (contacts, legal, cities, solutions…): breadcrumb, eyebrow, title, lead, actions. */
export function PageHero({ crumbs, eyebrow, title, lead, children, aside }: {
  crumbs: [string, string?][]; eyebrow?: string; title: ReactNode; lead?: ReactNode; children?: ReactNode; aside?: ReactNode;
}) {
  return (
    <section className="bg-surface">
      <Container className="flex flex-col gap-6 py-10 leading-[1.4] lg:flex-row lg:items-start lg:gap-14 lg:py-16">
        <div className="flex min-w-0 flex-1 flex-col items-start gap-4">
          <nav aria-label="Səhifə yolu" className="whitespace-pre-wrap text-[13px] font-medium text-muted">
            {crumbs.map(([label, href], i) => (
              <span key={label}>
                {i > 0 && "  /  "}
                {href ? <Link href={href} className="hover:text-ink">{label}</Link> : <span aria-current="page">{label}</span>}
              </span>
            ))}
          </nav>
          {eyebrow && <Eyebrow>{eyebrow}</Eyebrow>}
          <h1 className="text-[34px] font-bold text-ink lg:text-[48px] lg:leading-[1.25]">{title}</h1>
          {lead && <p className="max-w-[720px] text-base text-muted lg:text-lg">{lead}</p>}
          {children}
        </div>
        {aside && <div className="w-full lg:w-[520px] lg:shrink-0">{aside}</div>}
      </Container>
    </section>
  );
}
