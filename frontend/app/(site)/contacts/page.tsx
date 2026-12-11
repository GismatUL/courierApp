import Link from "next/link";
import type { Metadata } from "next";
import { StoreBadges } from "@/components/ui/Illustrations";
import { Band, H2 } from "@/components/ui/Section";
import { BusinessLeadSection } from "@/features/business/components/BusinessLeadSection";
import { Card } from "@/components/ui/Card";
import { PageHero } from "@/components/ui/PageHero";
import { LinkButton } from "@/components/ui/Button";
import { Lines } from "@/components/ui/Lines";
import { external, loadSite, type Support } from "@/lib/site";
import { copy, fill, loadTexts, type Copy } from "@/lib/texts";

export const revalidate = 300;

export const metadata: Metadata = { title: "Əlaqə — Kuryer.net", description: "Kuryer.net dəstək xidməti, biznes və kuryerlər üçün əlaqə məlumatları." };

/** The three team cards: title and text from the admin (Səhifə mətnləri › Əlaqə), contacts from Əlaqə və linklər. */
const teams = (SUPPORT: Support, t: Copy) => {
  const card = (key: string, title: string, text: string) => t.rows(key, [[title, text]], 2)[0] ?? ["", ""];
  return [
    { card: card("contacts_support", "Müştəri dəstəyi", "Sifariş, ödəniş və çatdırılma ilə bağlı suallar."), lines: [[SUPPORT.phone, SUPPORT.phoneHref], [SUPPORT.email, `mailto:${SUPPORT.email}`]] },
    { card: card("contacts_business", "Biznes üçün", "Müqavilə, fərdi tarif, API qoşulması və hesab-fakturalar."), lines: [[SUPPORT.businessEmail, `mailto:${SUPPORT.businessEmail}`], ["Təklif formu  ↗", "#lead"]] },
    { card: card("contacts_couriers", "Kuryerlər üçün", "Qeydiyyat, qrafik və ödənişlər barədə."), lines: [["Kuryer ol  ↗", "/courier"], ["Onlayn qeydiyyat  ↗", "/courier/signup"]] },
  ].filter((x) => x.card[0]);
};

export default async function ContactsPage() {
  const [{ support: SUPPORT, links, social }, texts] = await Promise.all([loadSite(), loadTexts()]);
  const t = copy(texts);
  const TEAMS = teams(SUPPORT, t);
  // "{dashboard}" in the text becomes the link to the personal account.
  const appText = t.s("contacts_app_text", "Sifariş verin, kuryeri izləyin, ünvanları yadda saxlayın. Tətbiq mağazalarda yayımlanana qədər bütün imkanlar saytda və {dashboard} mövcuddur.").split("{dashboard}");
  return (
    <>
      <PageHero
        crumbs={[["Ana səhifə", "/"], ["Əlaqə"]]}
        eyebrow={t.s("contacts_hero_eyebrow", "HƏR ZAMAN ƏLAQƏDƏYİK")}
        title={<Lines text={t.s("contacts_hero_title", "Sualınız var?\nYazın və ya zəng edin.")} />}
        lead={fill(t.s("contacts_hero_text", "Dəstək komandası {hours} arası zənglərə cavab verir, mesajlara isə gün ərzində."), { hours: SUPPORT.hours })}
        aside={
          <Card tone="white" className="gap-4">
            <p className="text-sm font-semibold text-muted">Dəstək xətti</p>
            <a href={SUPPORT.phoneHref} className="text-[32px] font-bold text-ink hover:text-link">{SUPPORT.phone}</a>
            <a href={`mailto:${SUPPORT.email}`} className="text-lg font-semibold text-link">{SUPPORT.email}</a>
            <p className="text-sm text-muted">İş saatları: {SUPPORT.hours}, hər gün</p>
            <LinkButton href="/tracking" variant="soft" size="lg" className="w-full">Sifarişi izlə&nbsp;&nbsp;↗</LinkButton>
          </Card>
        }
      />

      <Band className="lg:py-16">
        <H2>{t.s("contacts_teams_title", "Kimə müraciət edək?")}</H2>
        <div className="grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-5">
          {TEAMS.map(({ card: [title, text], lines }) => (
            <Card key={title}>
              <h3 className="text-[23px] font-bold text-ink">{title}</h3>
              <p className="text-[15px] text-muted">{text}</p>
              {lines.map(([l, href]) => (
                <a key={l} href={href} className="whitespace-pre text-[15px] font-semibold text-link">{l}</a>
              ))}
            </Card>
          ))}
        </div>
      </Band>

      <Band tone="subtle" className="lg:py-16">
        <div className="grid gap-6 lg:grid-cols-2 lg:gap-5">
          <Card tone="white">
            <h2 id="messengers" className="scroll-mt-[112px] text-[23px] font-bold text-ink">{t.s("contacts_messengers_title", "Messencerlər və sosial şəbəkələr")}</h2>
            <p className="text-[15px] text-muted">{t.s("contacts_messengers_text", "Sifariş nömrənizi yazın, operator çat vasitəsilə kömək etsin.")}</p>
            <div className="flex flex-wrap gap-3">
              {social.map((s) => (
                <a key={s.name} href={s.href} {...external(s.href)} className="flex items-center gap-2 rounded-xl bg-surface px-4 py-3 text-sm font-semibold text-ink hover:text-link">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={`/figma/social/${s.name.toLowerCase()}.svg`} alt="" width={20} height={20} className="rounded bg-night p-0.5" />
                  {s.name}
                </a>
              ))}
            </div>
          </Card>
          <Card tone="white">
            <h2 id="app" className="scroll-mt-[112px] text-[23px] font-bold text-ink">{t.s("contacts_app_title", "Mobil tətbiq")}</h2>
            <p className="text-[15px] text-muted">
              {appText.map((part, i) => (
                <span key={i}>{i > 0 && <Link href="/dashboard" className="text-link">şəxsi kabinetdə</Link>}{part}</span>
              ))}
            </p>
            <StoreBadges links={links} />
          </Card>
          <Card tone="white" className="lg:col-span-2">
            <h2 className="text-[23px] font-bold text-ink">Rekvizitlər</h2>
            <p className="text-[15px] text-ink">{SUPPORT.company} · {SUPPORT.taxId}</p>
            <p className="text-[15px] text-muted">Hüquqi ünvan: {SUPPORT.address}</p>
            <p className="text-[13px] text-muted">
              Hüquqi şəxslər üçün müqavilə və sənədlər: <Link href="/for-legals" className="text-link">Hüquqi şəxslərə  ↗</Link> · <Link href="/terms" className="text-link">İstifadə şərtləri</Link> · <Link href="/privacy" className="text-link">Məxfilik siyasəti</Link>
            </p>
          </Card>
        </div>
      </Band>

      <div id="lead" className="scroll-mt-[112px] lg:scroll-mt-[94px]">
        <BusinessLeadSection />
      </div>
    </>
  );
}
