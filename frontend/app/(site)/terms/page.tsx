import type { Metadata } from "next";
import { LegalPage } from "@/features/legal/components/LegalPage";
import { loadLegalPage } from "@/features/legal/api";
import { loadSite } from "@/lib/site";

export const metadata: Metadata = { title: "İstifadə şərtləri — Kuryer.net" };

// Edited in the admin (Sayt › Hüquqi səhifələr); re-read every 5 minutes.
export const revalidate = 300;

export default async function TermsPage() {
  const site = await loadSite();
  const page = await loadLegalPage("terms", site.support);
  return <LegalPage {...page} company={site.support.company} taxId={site.support.taxId} />;
}
