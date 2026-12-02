import type { ReactNode } from "react";

/** White step card: radius 24, p 24, gap 20, title 24/700. */
export function StepCard({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="flex flex-col gap-5 rounded-3xl bg-card p-6 leading-[1.4]">
      <h2 className="whitespace-pre text-2xl font-bold text-ink">{title}</h2>
      {children}
    </section>
  );
}
