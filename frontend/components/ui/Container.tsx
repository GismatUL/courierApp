import clsx from "clsx";
import type { ReactNode } from "react";

/** Page-width wrapper matching the 1440 Figma frames (64px side padding on desktop). */
export function Container({ className, children }: { className?: string; children: ReactNode }) {
  return <div className={clsx("mx-auto w-full max-w-page px-5 lg:px-16", className)}>{children}</div>;
}
