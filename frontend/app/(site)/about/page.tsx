import type { Metadata } from "next";
import { Band } from "@/components/ui/Section";
import { PageHero } from "@/components/ui/PageHero";
import { LinkButton } from "@/components/ui/Button";
import { AboutBlocks } from "@/features/about/components/AboutBlocks";
import { loadAbout } from "@/features/about/api";

// Edited in the admin (Sayt › Haqqımızda); re-read every 5 minutes.
export const revalidate = 300;

export const metadata: Metadata = { title: "Haqqımızda — Kuryer.net", description: "Kuryer.net haqqında: kim olduğumuz, necə işlədiyimiz, videolar və şəkillər." };

export default async function AboutPage() {
  const about = await loadAbout();
  return (
    <>
      <PageHero crumbs={[["Ana səhifə", "/"], ["Haqqımızda"]]} eyebrow="KURYER.NET" title={about.title} lead={about.lead || undefined}>
        <LinkButton href="/order" variant="accent" size="lg">Sifariş et&nbsp;&nbsp;↗</LinkButton>
      </PageHero>
      {about.blocks.length > 0 && (
        <Band className="lg:py-16">
          <AboutBlocks blocks={about.blocks} />
        </Band>
      )}
    </>
  );
}
