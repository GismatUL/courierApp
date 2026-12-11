import Link from "next/link";
import type { Metadata } from "next";
import { Band, H2 } from "@/components/ui/Section";
import { BusinessLeadSection } from "@/features/business/components/BusinessLeadSection";
import { Card } from "@/components/ui/Card";
import { PageHero } from "@/components/ui/PageHero";
import { LinkButton } from "@/components/ui/Button";
import { Lines } from "@/components/ui/Lines";
import { copy, loadTexts } from "@/lib/texts";

export const revalidate = 300;

export const metadata: Metadata = { title: "İnteqrasiyalar — Kuryer.net", description: "API, e-ticarət platformaları, CSV və komanda hesabları ilə çatdırılmanı avtomatlaşdırın." };

// [mark, title, text, link label, href, status]
const WAYS = [
  ["{ }", "REST API", "Sifarişləri, qiyməti və statusları öz saytınızdan, CRM və ya ERP sisteminizdən idarə edin.", "API sənədləri", "/developers", "Mövcuddur"],
  ["↗", "Sayt və kabinet", "Əlavə quraşdırma olmadan: sifariş, izləmə, ünvanlar kitabçası, CSV ixracı, aylıq hesab-faktura.", "Sifariş yarat", "/order", "Mövcuddur"],
  ["☺", "Komanda hesabları", "Operatorlarınızı rolla dəvət edin: sifariş verən, maliyyə, administrator.", "Kabinetə keç", "/dashboard", "Mövcuddur"],
  ["▤", "Toplu sifariş (CSV)", "Çoxlu ünvanı bir dəfəyə yükləyin — menecer faylı sizin üçün qəbul edir.", "Menecerə yaz", "#lead", "Menecer vasitəsilə"],
];
const PLATFORMS = ["WooCommerce", "OpenCart", "Shopify", "Tilda", "1C", "Bitrix24"];

export default async function IntegrationsPage() {
  const t = copy(await loadTexts());
  const ways = t.rows("integrations_ways", WAYS, 6);
  const platforms = t.list("integrations_platforms", PLATFORMS);
  return (
    <>
      <PageHero
        crumbs={[["Ana səhifə", "/"], ["Biznes üçün", "/business"], ["İnteqrasiyalar"]]}
        eyebrow={t.s("integrations_hero_eyebrow", "SİZİN SİSTEMİNİZLƏ BİR ADDIMDA")}
        title={<Lines text={t.s("integrations_hero_title", "Çatdırılmanı\navtomatlaşdırın.")} />}
        lead={t.s("integrations_hero_text", "Sifarişlər öz sisteminizdən gəlsin, statuslar geri qayıtsın, alıcı SMS ilə izləmə linki alsın.")}
      >
        <div className="flex flex-wrap gap-3">
          <LinkButton href="/developers" variant="accent" size="lg">API sənədləri&nbsp;&nbsp;↗</LinkButton>
          <LinkButton href="#lead" variant="soft" size="lg">Qoşulmaq üçün müraciət</LinkButton>
        </div>
      </PageHero>

      <Band className="lg:py-16">
        <H2>{t.s("integrations_ways_title", "Qoşulma üsulları")}</H2>
        <div className="grid gap-6 lg:grid-cols-2 lg:gap-5">
          {ways.map(([mark, title, text, label, href, status]) => (
            <Card key={title}>
              <div className="flex items-start justify-between gap-3">
                <p className="text-[30px] font-bold text-link">{mark}</p>
                {status && <span className="rounded-xl bg-card px-3 py-1.5 text-xs font-semibold text-muted">{status}</span>}
              </div>
              <h3 className="text-[23px] font-bold text-ink">{title}</h3>
              <p className="text-[15px] text-muted">{text}</p>
              {label && href && <Link href={href} className="text-sm font-semibold text-link">{label}&nbsp;&nbsp;↗</Link>}
            </Card>
          ))}
        </div>
      </Band>

      <Band tone="subtle" className="lg:py-16">
        <H2>{t.s("integrations_platforms_title", "E-ticarət platformaları")}</H2>
        <p className="text-[17px] text-muted">{t.s("integrations_platforms_text", "Hazır modullar hazırlanır. İndi API ilə və ya bizim komandamızın köməyi ilə qoşulun — platformanızı yazın, prioritet veririk.")}</p>
        <ul className="grid grid-cols-2 gap-4 lg:grid-cols-6">
          {platforms.map((p) => (
            <li key={p} className="rounded-[20px] bg-card p-5 text-center text-lg font-bold text-muted">{p}</li>
          ))}
        </ul>
      </Band>

      <div id="lead" className="scroll-mt-[112px] lg:scroll-mt-[94px]">
        <BusinessLeadSection />
      </div>
    </>
  );
}
