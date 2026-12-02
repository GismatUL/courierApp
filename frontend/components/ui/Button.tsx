import clsx from "clsx";
import Link from "next/link";
import type { ButtonHTMLAttributes, ReactNode } from "react";

type Variant = "primary" | "accent" | "secondary" | "soft" | "ghost";
type Size = "sm" | "md" | "lg";

/** Figma "Button / …" (15 · Dizayn sistemi › 03): Primary, Secondary, Ghost, Disabled; Large p18 / Small p12. */
const variants: Record<Variant, string> = {
  primary: "bg-brand-500 text-white hover:bg-brand-600 active:bg-brand-700",
  accent: "bg-amber-500 text-white hover:bg-[#B01D22] active:bg-[#9E1A1F]",
  secondary: "bg-card text-ink ring-1 ring-line hover:ring-slate-300",
  soft: "bg-brand-surface text-ink hover:bg-brand-100 active:bg-brand-200",
  ghost: "bg-card text-ink hover:bg-surface active:bg-line",
};
const sizes: Record<Size, string> = {
  sm: "min-h-[45px] p-3 text-[15px] leading-[1.4]",
  md: "min-h-[45px] p-3 text-[15px] leading-[1.4]",
  lg: "min-h-[57px] p-[18px] text-[15px] leading-[1.4]",
};

export function btn(variant: Variant = "primary", size: Size = "md", extra?: string) {
  return clsx(
    "inline-flex items-center justify-center gap-3 rounded-xl text-center font-semibold transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-brand-200 disabled:cursor-not-allowed disabled:bg-line disabled:text-muted",
    variants[variant], sizes[size], extra,
  );
}

export function Button({ variant, size, className, ...p }: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: Variant; size?: Size }) {
  return <button className={btn(variant, size, className)} {...p} />;
}

export function LinkButton({ href, variant, size, className, children }: { href: string; variant?: Variant; size?: Size; className?: string; children: ReactNode }) {
  return <Link href={href} className={btn(variant, size, className)}>{children}</Link>;
}
