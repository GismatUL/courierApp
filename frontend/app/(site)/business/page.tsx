import clsx from "clsx";
import type { Metadata } from "next";
import { Band, H2 } from "@/components/ui/Section";
import { Lines } from "@/components/ui/Lines";
import { BusinessLeadSection } from "@/features/business/components/BusinessLeadSection";
import { IntegrationsSection } from "@/features/business/components/IntegrationsSection";
import { Container } from "@/components/ui/Container";
import { LinkButton } from "@/components/ui/Button";
import { copy, loadTexts } from "@/lib/texts";

/* Figma frame "05 · Biznes üçün" (2:20241). Texts: Sayt məzmunu › Səhifə mətnləri › Biznes üçün. */

export const revalidate = 300;

export const metadata: Metadata = {
  title: "Biznes üçün çatdırılma — Kuryer.net",
  description: "Ayda 30+ çatdırılma üçün fərdi tarif, şəxsi menecer, sonradan ödəniş, API və nağd ödənişin toplanması.",
};

// [volume, name, price, note, "+" = featured]
const TIERS = [
  ["<30 çatdırılma / ay", "Başlanğıc", "Standart tarif", "Müqaviləsiz birdəfəlik göndərişlər", ""],
  ["30–300 çatdırılma / ay", "Böyüyən biznes", "−10%-dək", "Şəxsi menecer və sonradan ödəniş", "+"],
  ["300+ çatdırılma / ay", "Fərdi həll", "Xüsusi təklif", "API, SLA və xüsusi əməliyyat dəstəyi", ""],
];
// [brand, metric, title, text]
const CASES = [
  ["ALMA market", "−28%", "Əməliyyat vaxtına qənaət", "Gündəlik sifarişləri API ilə avtomatik ötürən yerli market."],
  ["BLOOM", "96%", "Vaxtında çatdırılma", "Bayram günlərində də hər ünvana vaxtında çatan gül mağazası."],
  ["urban.store", "2×", "Daha çox göndəriş", "Sınaq və geri qaytarma xidməti ilə daha rahat alış-veriş."],
];
const INCLUDED = ["Elektron müqavilə və hesab-faktura", "Ay sonunda vahid ödəniş", "Artırılmış bəyan edilmiş dəyər", "API və komanda üzvləri", "Nağd ödənişin toplanması"];

export default async function BusinessPage() {
  const t = copy(await loadTexts());
  const included = t.list("business_included", INCLUDED);
  const tiers = t.rows("business_tiers", TIERS, 5);
  const cases = t.rows("business_cases", CASES, 4);
  const tiersNote = t.s("business_tiers_note", "Aşağıdakı endirimlər nümunədir. Dəqiq təklif marşrut və həcmə görə hazırlanır.");
  const casesNote = t.s("business_cases_note", "Nümunə müştəri hekayələri · təqdimat məqsədli göstəricilər");
  const button = t.s("business_hero_button", "Biznes təklifi al");
  const tags = t.s("business_hero_tags", "30+ çatdırılma / ay  ·  Fərdi tarif  ·  Şəxsi menecer");
  return (
    <>
      {/* Business hero 2:20243 */}
      <section className="bg-night">
        <Container className="flex flex-col gap-6 py-[72px] leading-[1.4] lg:flex-row lg:items-start">
          <div className="flex flex-col items-start gap-4 lg:w-[720px] lg:min-w-0 lg:shrink">
            <p className="text-xs font-bold text-[#FFB800]">{t.s("business_hero_eyebrow", "SADƏCƏ KURYER DEYİL — BİZNESİNİZİN BİR HİSSƏSİ")}</p>
            <h1 className="text-[40px] font-bold text-white md:text-[56px]"><Lines text={t.s("business_hero_title", "Çatdırılmanı bizə,\nböyüməyi özünüzə\nhəvalə edin.")} /></h1>
            <p className="text-lg text-[#C6D3E5]">{t.s("business_hero_text", "Onlayn mağazalardan böyük şirkətlərə. Bütün Azərbaycan üzrə bir müqavilə, bir hesab, etibarlı logistika.")}</p>
            {button && <LinkButton href="#lead" variant="accent" size="lg" className="w-full max-w-[300px]">{button}&nbsp;&nbsp;↗</LinkButton>}
            {tags && <p className="whitespace-pre-wrap text-sm font-medium text-white">{tags}</p>}
          </div>
          {included.length > 0 && (
            <div className="flex flex-col gap-5 rounded-3xl bg-[#1B2C46] p-8 text-white lg:w-[568px] lg:min-w-0 lg:shrink">
              <h2 className="text-[26px] font-bold">{t.s("business_included_title", "Biznes hesabınıza daxildir")}</h2>
              {included.map((x) => <p key={x} className="whitespace-pre-wrap text-[17px] font-medium">{`✓  ${x}`}</p>)}
            </div>
          )}
        </Container>
      </section>

      {/* Volume pricing 2:20244 */}
      {tiers.length > 0 && (
        <Band tone="subtle" className="py-16 leading-[1.4]">
          <H2>{t.s("business_tiers_title", "Həcm artır. Tarif azalır.")}</H2>
          {tiersNote && <p className="text-[15px] text-muted">{tiersNote}</p>}
          <div className="grid gap-6 md:grid-cols-3 md:items-start">
            {tiers.map(([volume, name, price, note, flag]) => {
              const featured = flag === "+";
              return (
                <div key={name} className={clsx("flex flex-col gap-5 rounded-3xl p-7", featured ? "bg-brand-surface" : "bg-card")}>
                  <p className="text-sm font-semibold text-link">{volume}</p>
                  <h3 className="text-[25px] font-bold text-ink">{name}</h3>
                  <p className="text-[32px] font-bold text-ink">{price}</p>
                  <p className="text-[15px] text-muted">{note}</p>
                  <LinkButton href="#lead" variant={featured ? "accent" : "soft"} size="lg" className="w-full">Təklif al&nbsp;&nbsp;↗</LinkButton>
                </div>
              );
            })}
          </div>
        </Band>
      )}

      {/* Case studies 2:20245 */}
      {cases.length > 0 && (
        <Band className="py-16 leading-[1.4]">
          <H2>{t.s("business_cases_title", "Hər biznesə uyğun çatdırılma.")}</H2>
          {casesNote && <p className="text-[13px] text-muted">{casesNote}</p>}
          <div className="grid gap-6 md:grid-cols-3 md:items-start">
            {cases.map(([brand, metric, title, text]) => (
              <div key={brand + title} className="flex flex-col gap-5 rounded-3xl bg-surface p-6">
                <p className="text-[23px] font-bold text-muted">{brand}</p>
                <p className="text-[52px] font-bold text-link">{metric}</p>
                <h3 className="text-xl font-semibold text-ink">{title}</h3>
                <p className="text-[15px] text-muted">{text}</p>
              </div>
            ))}
          </div>
        </Band>
      )}

      <IntegrationsSection />
      <div id="lead" className="scroll-mt-[112px] lg:scroll-mt-[94px]">
        <BusinessLeadSection />
      </div>
    </>
  );
}
