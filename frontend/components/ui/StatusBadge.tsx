import clsx from "clsx";
import type { ReactNode } from "react";

/** Figma "Badge / …" order statuses: p 10, radius 12, 13/600. */
const STATUS_TONE = {
  onway: "bg-brand-surface text-link",
  delivered: "bg-[#E5F6EE] text-[#087F5B]",
  searching: "bg-amber-surface text-[#805800]",
  cancelled: "bg-[#FCECEB] text-[#BD362E]",
} as const;
export type StatusTone = keyof typeof STATUS_TONE;
export function StatusBadge({ tone, children, className }: { tone: StatusTone; children: ReactNode; className?: string }) {
  return <span className={clsx("inline-block rounded-xl p-2.5 text-[13px] font-semibold leading-[1.4]", STATUS_TONE[tone], className)}>{children}</span>;
}
