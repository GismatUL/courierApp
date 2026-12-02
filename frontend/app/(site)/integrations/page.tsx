import Link from "next/link";
import type { Metadata } from "next";
import { Band, H2 } from "@/components/ui/Section";
import { BusinessLeadSection } from "@/features/business/components/BusinessLeadSection";
import { Card } from "@/components/ui/Card";
import { PageHero } from "@/components/ui/PageHero";
import { LinkButton } from "@/components/ui/Button";

export const metadata: Metadata = { title: "İnteqrasiyalar — Kuryer.net", description: "API, e-ticarət platformaları, CSV və komanda hesabları ilə çatdırılmanı avtomatlaşdırın." };

const WAYS = [
  { mark: "{ }", t: "REST API", d: "Sifarişləri, qiyməti və statusları öz saytınızdan, CRM və ya ERP sisteminizdən idarə edin.", href: "/developers", l: "API sənədləri", status: "Mövcuddur" },
  { mark: "↗", t: "Sayt və kabinet", d: "Əlavə quraşdırma olmadan: sifariş, izləmə, ünvanlar kitabçası, CSV ixracı, aylıq hesab-faktura.", href: "/order", l: "Sifariş yarat", status: "Mövcuddur" },
  { mark: "☺", t: "Komanda hesabları", d: "Operatorlarınızı rolla dəvət edin: sifariş verən, maliyyə, administrator.", href: "/dashboard", l: "Kabinetə keç", status: "Mövcuddur" },
  { mark: "▤", t: "Toplu sifariş (CSV)", d: "Çoxlu ünvanı bir dəfəyə yükləyin — menecer faylı sizin üçün qəbul edir.", href: "#lead", l: "Menecerə yaz", status: "Menecer vasitəsilə" },
];
const PLATFORMS = ["WooCommerce", "OpenCart", "Shopify", "Tilda", "1C", "Bitrix24"];

export default function IntegrationsPage() {
  return (
    <>
      <PageHero
        crumbs={[["Ana səhifə", "/"], ["Biznes üçün", "/business"], ["İnteqrasiyalar"]]}
        eyebrow="SİZİN SİSTEMİNİZLƏ BİR ADDIMDA"
        title={<>Çatdırılmanı<br />avtomatlaşdırın.</>}
        lead="Sifarişlər öz sisteminizdən gəlsin, statuslar geri qayıtsın, alıcı SMS ilə izləmə linki alsın."
      >
        <div className="flex flex-wrap gap-3">
          <LinkButton href="/developers" variant="accent" size="lg">API sənədləri&nbsp;&nbsp;↗</LinkButton>
          <LinkButton href="#lead" variant="soft" size="lg">Qoşulmaq üçün müraciət</LinkButton>
        </div>
      </PageHero>

      <Band className="lg:py-16">
        <H2>Qoşulma üsulları</H2>
        <div className="grid gap-6 lg:grid-cols-2 lg:gap-5">
          {WAYS.map((w) => (
            <Card key={w.t}>
              <div className="flex items-start justify-between gap-3">
                <p className="text-[30px] font-bold text-link">{w.mark}</p>
                <span className="rounded-xl bg-card px-3 py-1.5 text-xs font-semibold text-muted">{w.status}</span>
              </div>
              <h3 className="text-[23px] font-bold text-ink">{w.t}</h3>
              <p className="text-[15px] text-muted">{w.d}</p>
              <Link href={w.href} className="text-sm font-semibold text-link">{w.l}&nbsp;&nbsp;↗</Link>
            </Card>
          ))}
        </div>
      </Band>

      <Band tone="subtle" className="lg:py-16">
        <H2>E-ticarət platformaları</H2>
        <p className="text-[17px] text-muted">Hazır modullar hazırlanır. İndi API ilə və ya bizim komandamızın köməyi ilə qoşulun — platformanızı yazın, prioritet veririk.</p>
        <ul className="grid grid-cols-2 gap-4 lg:grid-cols-6">
          {PLATFORMS.map((p) => (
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
