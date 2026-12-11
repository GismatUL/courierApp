import type { Metadata } from "next";
import { Header } from "@/components/layout/Header";
import { Footer } from "@/components/layout/Footer";
import { LinkButton } from "@/components/ui/Button";
import { loadSite } from "@/lib/site";

export const metadata: Metadata = { title: "Səhifə tapılmadı — Kuryer.net", robots: { index: false } };

/** Unknown URLs outside the (site) group (e.g. /help) get the site's 404 with its header and footer, not Next's bare page. */
export default async function NotFound() {
  const site = await loadSite();
  return (
    <>
      <Header />
      <main>
        <div className="mx-auto max-w-md px-4 py-24 text-center">
          <div className="text-7xl font-extrabold text-link">404</div>
          <p className="mt-4 text-muted">Səhifə tapılmadı</p>
          <LinkButton href="/" className="mt-8">Ana səhifə</LinkButton>
        </div>
      </main>
      <Footer site={site} />
    </>
  );
}
