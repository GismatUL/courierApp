import type { ReactNode } from "react";
import clsx from "clsx";

/** Rounded card used across the secondary pages. */
export const Card = ({ children, className, tone = "subtle" }: { children: ReactNode; className?: string; tone?: "subtle" | "white" | "brand" }) => (
  <div className={clsx("flex flex-col gap-3 rounded-[20px] p-5 leading-[1.4] lg:rounded-3xl lg:p-6", { subtle: "bg-surface", white: "bg-card", brand: "bg-brand-surface" }[tone], className)}>
    {children}
  </div>
);
