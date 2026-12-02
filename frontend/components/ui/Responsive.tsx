import clsx from "clsx";
import type { ReactNode } from "react";

/** Mobile-only / desktop-only wrappers for places where the frames use different copy or structure. */
export const Mob = ({ children, className }: { children: ReactNode; className?: string }) => <div className={clsx("contents lg:hidden", className)}>{children}</div>;
export const Desk = ({ children, className }: { children: ReactNode; className?: string }) => <div className={clsx("hidden lg:contents", className)}>{children}</div>;
