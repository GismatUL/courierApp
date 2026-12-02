import type { ReactNode } from "react";
import clsx from "clsx";

export function Panel({ id, title, children, className }: { id?: string; title: string; children: ReactNode; className?: string }) {
  return (
    <section id={id} className={clsx("flex scroll-mt-6 flex-col gap-5 rounded-3xl bg-card p-6", className)}>
      <h2 className="text-[22px] font-bold text-ink">{title}</h2>
      {children}
    </section>
  );
}

export const pill = "rounded-3xl bg-surface p-3 text-[13px] font-medium text-ink outline-none";