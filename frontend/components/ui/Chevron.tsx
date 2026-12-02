import clsx from "clsx";
import type { ReactNode } from "react";

/** Down/up chevron as SVG. Replaces the design's "⌄"/"⌃" glyphs, which need a symbol font and render
 *  small and low in browser fonts. Inherits the text colour. */
export function Chevron({ up, size = 12, className }: { up?: boolean; size?: number; className?: string }) {
  return (
    <svg viewBox="0 0 12 12" width={size} height={size} fill="none" aria-hidden className={clsx("inline-block shrink-0 transition-transform", up && "rotate-180", className)}>
      <path d="M3 4.5 6 7.5 9 4.5" stroke="currentColor" strokeWidth={1.6} strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  );
}

/** Wraps a native <select> (give it `pr-6`) and draws the chevron over its right edge. */
export function SelectChevron({ children, className, inset = "right-0" }: { children: ReactNode; className?: string; inset?: string }) {
  return (
    <span className={clsx("relative block", className)}>
      {children}
      <Chevron className={clsx("pointer-events-none absolute top-1/2 -translate-y-1/2", inset)} />
    </span>
  );
}
