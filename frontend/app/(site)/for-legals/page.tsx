import Link from "next/link";
import type { Metadata } from "next";
import { Band, H2 } from "@/components/ui/Section";
import { BusinessLeadSection } from "@/features/business/components/BusinessLeadSection";
import { Card } from "@/components/ui/Card";
import { PageHero } from "@/components/ui/PageHero";
import { LinkButton } from "@/components/ui/Button";
import { Lines } from "@/components/ui/Lines";
import { loadSite } from "@/lib/site";
import { copy, loadTexts } from "@/lib/texts";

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
  const [{ support: SUPPORT }, texts] = await Promise.all([loadSite(), loadTexts()]);
  const t = copy(texts);
  const steps = t.rows("legals_steps", STEPS, 2);
  const docs = t.rows("legals_docs", DOCS, 2);
  const payment = t.rows("legals_payment", PAYMENT, 2);
  return (
    <>
      <PageHero
        crumbs={[["Ana səhifə", "/"], ["Biznes üçün", "/business"], ["Hüquqi şəxslər"]]}
        eyebrow={t.s("legals_hero_eyebrow", "MÜQAVİLƏ · HESAB-FAKTURA · BANK KÖÇÜRMƏSİ")}
        title={<Lines text={t.s("legals_hero_title", "Hüquqi şəxslər üçün\nşəffaf sənədləşmə.")} />}
        lead={t.s("legals_hero_text", "Şirkətiniz adına çatdırılma sifariş edin, bank köçürməsi ilə ödəyin, ay sonunda bütün sənədləri bir yerdə alın.")}
        aside={
          <Card tone="brand" className="gap-4">
            <p className="text-[19px] font-bold text-ink">{t.s("legals_new_title", "Yeni şirkətlər üçün")}</p>
            <p className="text-[15px] text-muted">{t.s("legals_new_text", "Qeydiyyatdan sonra ilk sifarişə promokodla endirim. Promokodu menecerinizdən alın.")}</p>
            <LinkButton href="/register" variant="accent" size="lg" className="w-full">Biznes hesabı yarat&nbsp;&nbsp;↗</LinkButton>
            <LinkButton href="#lead" variant="soft" size="lg" className="w-full">Menecerlə əlaqə&nbsp;&nbsp;↗</LinkButton>
          </Card>
        }
      />

      <Band className="lg:py-16">
        <H2>{t.s("legals_steps_title", "Necə başlamaq olar?")}</H2>
        <ol className="grid gap-6 lg:grid-cols-4 lg:gap-5">
          {steps.map(([t, d], i) => (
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
            <h2 className="text-[26px] font-bold text-ink">{t.s("legals_docs_title", "Hesabat sənədləri")}</h2>
            {docs.map(([t, d]) => (
              <p key={t} className="text-[15px] text-ink"><b>✓ {t}.</b> <span className="text-muted">{d}</span></p>
            ))}
          </Card>
          <Card tone="white">
            <h2 className="text-[26px] font-bold text-ink">{t.s("legals_payment_title", "Ödəniş üsulları")}</h2>
            {payment.map(([t, d]) => (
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
