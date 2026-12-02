import clsx from "clsx";

/** Downloaded Figma icon (public/figma/icons), rendered at its design size. */
export function FigmaIcon({ name, size = 32, className }: { name: string; size?: number; className?: string }) {
  // eslint-disable-next-line @next/next/no-img-element
  return <img src={`/figma/icons/${name}.svg`} alt="" width={size} height={size} style={{ width: size, height: size }} className={clsx("shrink-0 self-start", className)} />;
}
