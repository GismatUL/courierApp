import type { ReactNode } from "react";
import { Header } from "@/components/layout/Header";
import { Footer } from "@/components/layout/Footer";
import { SiteChrome } from "@/components/layout/SiteChrome";

/** Public site pages: Figma frames with "Header / Desktop" and "Footer / Desktop". */
export default function SiteLayout({ children }: { children: ReactNode }) {
  return (
    <>
      <SiteChrome><Header /></SiteChrome>
      <main>{children}</main>
      <SiteChrome><Footer /></SiteChrome>
    </>
  );
}
