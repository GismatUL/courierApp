import type { ReactNode } from "react";
import { Header } from "@/components/layout/Header";
import { Footer } from "@/components/layout/Footer";
import { SiteChrome } from "@/components/layout/SiteChrome";
import { loadSite } from "@/lib/site";

/** Public site pages: Figma frames with "Header / Desktop" and "Footer / Desktop". */
export default async function SiteLayout({ children }: { children: ReactNode }) {
  const site = await loadSite();
  return (
    <>
      <SiteChrome><Header /></SiteChrome>
      <main>{children}</main>
      <SiteChrome><Footer site={site} /></SiteChrome>
    </>
  );
}
