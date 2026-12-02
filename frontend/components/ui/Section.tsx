import clsx from "clsx";
import type { ReactNode } from "react";
import { Container } from "@/components/ui/Container";

/* Section building blocks shared by several Figma frames (home, business, …).
   Desktop (≥ lg) follows the 1440 frames; below lg the 390 mobile frames (px 20, py 40, gap 24). */

export function Band({ tone = "white", className, children, id }: { tone?: "white" | "subtle" | "brand" | "blue"; className?: string; children: ReactNode; id?: string }) {
  const bg = { white: "bg-card", subtle: "bg-surface", brand: "bg-brand-surface", blue: "bg-brand-500" }[tone];
  return (
    <section id={id} className={bg}>
      <Container className={clsx("flex flex-col gap-6 py-10 lg:gap-8", className)}>{children}</Container>
    </section>
  );
}
export const Eyebrow = ({ children, className }: { children: ReactNode; className?: string }) => (
  <p className={clsx("text-xs font-bold leading-[1.4] text-link", className)}>{children}</p>
);
/** Section heading: 30px (mobile "Section / 30") → 40px (desktop "Heading / 40"). */
export const H2 = ({ children, className }: { children: ReactNode; className?: string }) => (
  <h2 className={clsx("text-[30px] font-bold leading-[1.4] text-ink lg:text-[40px]", className)}>{children}</h2>
);
