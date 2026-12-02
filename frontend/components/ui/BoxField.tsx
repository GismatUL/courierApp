import type { ReactNode } from "react";

/** Figma "Input / Default": bordered box, label 12/600 muted above value 15/600. */
export function BoxField({ label, children, className = "", normalCase }: { label: string; children: ReactNode; className?: string; normalCase?: boolean }) {
  return (
    <label className={`flex flex-col gap-3 rounded-xl border border-line bg-card p-4 leading-[1.4] focus-within:border-brand-500 ${className}`}>
      <span className={`text-xs font-semibold text-muted ${normalCase ? "" : "uppercase"}`}>{label}</span>
      {children}
    </label>
  );
}
