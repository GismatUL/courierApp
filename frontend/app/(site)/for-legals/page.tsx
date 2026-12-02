import Link from "next/link";
import type { Metadata } from "next";
import { Band, H2 } from "@/components/ui/Section";
import { BusinessLeadSection } from "@/features/business/components/BusinessLeadSection";
import { Card } from "@/components/ui/Card";
import { PageHero } from "@/components/ui/PageHero";
import { LinkButton } from "@/components/ui/Button";
import { loadSite } from "@/lib/site";

export const revalidate = 300;

export const metadata: Metadata = { title: "Hüquqi şəxslər üçün — Kuryer.net", description: "Müqavilə, bank köçürməsi, aylıq hesab-faktura və hesabat sənədləri." };

const STEPS = [
  ["Biznes hesabı yaradın", "Telefonla qeydiyyatdan keçin və hesab növü olaraq «Biznes» seçin."],
  ["Müqavilə bağlayın", "Rekvizitləri göndərin — elektron müqaviləni 1 iş günü ərzində hazırlayırıq."],
  ["Balansı artırın və ya sonradan ödəyin", "Bank köçürməsi ilə balansı doldurun; ayda 30+ çatdırılmada sonradan ödəniş mümkündür."],
  ["Sifariş verin", "Saytdan, komanda üzvlərinin hesablarından və ya API ilə. Hər şey bir hesabda."],
];
const DOCS = [
  ["Müqavilə", "Xidmət göstərilməsi haqqında elektron müqavilə."],
  ["Aylıq hesab-faktura", "Hər ayın 1-də kabinetdə: bütün çatdırılmalar bir sənəddə, çap və PDF."],
  ["Təhvil-təslim aktı", "Ay üzrə göstərilmiş xidmətlərin aktı (sorğu ilə)."],
  ["Sifarişlər reyestri", "Kabinetdən CSV ixracı: marşrut, status, məbləğ, ödəniş üsulu."],
];
const PAYMENT = [
  ["Bank köçürməsi", "Müqavilə əsasında hesab-faktura ilə."],
  ["Şirkət balansı", "Sifariş verildikdə balansdan avtomatik silinir; qalığı kabinetdə görürsünüz."],
  ["Korporativ kart", "Hər sifarişi kartla onlayn ödəyin."],
];

export default async function ForLegalsPage() {
  const { support: SUPPORT } = await loadSite();
  return (
    <>
      <PageHero
        crumbs={[["Ana səhifə", "/"], ["Biznes üçün", "/business"], ["Hüquqi şəxslər"]]}
        eyebrow="MÜQAVİLƏ · HESAB-FAKTURA · BANK KÖÇÜRMƏSİ"
        title={<>Hüquqi şəxslər üçün<br />şəffaf sənədləşmə.</>}
        lead="Şirkətiniz adına çatdırılma sifariş edin, bank köçürməsi ilə ödəyin, ay sonunda bütün sənədləri bir yerdə alın."
        aside={
          <Card tone="brand" className="gap-4">
            <p className="text-[19px] font-bold text-ink">Yeni şirkətlər üçün</p>
            <p className="text-[15px] text-muted">Qeydiyyatdan sonra ilk sifarişə promokodla endirim. Promokodu menecerinizdən alın.</p>
            <LinkButton href="/register" variant="accent" size="lg" className="w-full">Biznes hesabı yarat&nbsp;&nbsp;↗</LinkButton>
            <LinkButton href="#lead" variant="soft" size="lg" className="w-full">Menecerlə əlaqə&nbsp;&nbsp;↗</LinkButton>
          </Card>
        }
      />

      <Band className="lg:py-16">
        <H2>Necə başlamaq olar?</H2>
        <ol className="grid gap-6 lg:grid-cols-4 lg:gap-5">
          {STEPS.map(([t, d], i) => (
            <li key={t}>
              <Card className="h-full">
                <p className="text-[30px] font-bold text-link">{String(i + 1).padStart(2, "0")}</p>
                <h3 className="text-xl font-bold text-ink">{t}</h3>
                <p className="text-[15px] text-muted">{d}</p>
              </Card>
            </li>
          ))}
        </ol>
      </Band>

      <Band tone="subtle" className="lg:py-16">
        <div className="grid gap-6 lg:grid-cols-2 lg:gap-5">
          <Card tone="white">
            <h2 className="text-[26px] font-bold text-ink">Hesabat sənədləri</h2>
            {DOCS.map(([t, d]) => (
              <p key={t} className="text-[15px] text-ink"><b>✓ {t}.</b> <span className="text-muted">{d}</span></p>
            ))}
          </Card>
          <Card tone="white">
            <h2 className="text-[26px] font-bold text-ink">Ödəniş üsulları</h2>
            {PAYMENT.map(([t, d]) => (
              <p key={t} className="text-[15px] text-ink"><b>✓ {t}.</b> <span className="text-muted">{d}</span></p>
            ))}
            <p className="text-[13px] text-muted">
              Rekvizitlər: {SUPPORT.company}, {SUPPORT.taxId}. Sənədlərlə bağlı suallar: <a href={`mailto:${SUPPORT.businessEmail}`} className="text-link">{SUPPORT.businessEmail}</a>
            </p>
          </Card>
        </div>
        <p className="text-sm text-muted">
          Ətraflı: <Link href="/business" className="text-link">Biznes üçün tariflər</Link> · <Link href="/developers" className="text-link">API</Link> · <Link href="/terms" className="text-link">İstifadə şərtləri</Link>
        </p>
      </Band>

      <div id="lead" className="scroll-mt-[112px] lg:scroll-mt-[94px]">
        <BusinessLeadSection />
      </div>
    </>
  );
}
