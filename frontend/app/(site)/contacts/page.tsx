import Link from "next/link";
import type { Metadata } from "next";
import { StoreBadges } from "@/components/ui/Illustrations";
import { Band, H2 } from "@/components/ui/Section";
import { BusinessLeadSection } from "@/features/business/components/BusinessLeadSection";
import { Card } from "@/components/ui/Card";
import { PageHero } from "@/components/ui/PageHero";
import { LinkButton } from "@/components/ui/Button";
import { external, loadSite, type Support } from "@/lib/site";

export const revalidate = 300;

export const metadata: Metadata = { title: "Əlaqə — Kuryer.net", description: "Kuryer.net dəstək xidməti, biznes və kuryerlər üçün əlaqə məlumatları." };

const teams = (SUPPORT: Support) => [
  { t: "Müştəri dəstəyi", d: "Sifariş, ödəniş və çatdırılma ilə bağlı suallar.", lines: [[SUPPORT.phone, SUPPORT.phoneHref], [SUPPORT.email, `mailto:${SUPPORT.email}`]] },
  { t: "Biznes üçün", d: "Müqavilə, fərdi tarif, API qoşulması və hesab-fakturalar.", lines: [[SUPPORT.businessEmail, `mailto:${SUPPORT.businessEmail}`], ["Təklif formu  ↗", "#lead"]] },
  { t: "Kuryerlər üçün", d: "Qeydiyyat, qrafik və ödənişlər barədə.", lines: [["Kuryer ol  ↗", "/courier"], ["Onlayn qeydiyyat  ↗", "/courier/signup"]] },
];

export default async function ContactsPage() {
  const { support: SUPPORT, links, social } = await loadSite();
  const TEAMS = teams(SUPPORT);
  return (
    <>
      <PageHero
        crumbs={[["Ana səhifə", "/"], ["Əlaqə"]]}
        eyebrow="HƏR ZAMAN ƏLAQƏDƏYİK"
        title={<>Sualınız var?<br />Yazın və ya zəng edin.</>}
        lead={`Dəstək komandası ${SUPPORT.hours} arası zənglərə cavab verir, mesajlara isə gün ərzində.`}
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
        <H2>Kimə müraciət edək?</H2>
        <div className="grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-5">
          {TEAMS.map((x) => (
            <Card key={x.t}>
              <h3 className="text-[23px] font-bold text-ink">{x.t}</h3>
              <p className="text-[15px] text-muted">{x.d}</p>
              {x.lines.map(([l, href]) => (
                <a key={l} href={href} className="whitespace-pre text-[15px] font-semibold text-link">{l}</a>
              ))}
            </Card>
          ))}
        </div>
      </Band>

      <Band tone="subtle" className="lg:py-16">
        <div className="grid gap-6 lg:grid-cols-2 lg:gap-5">
          <Card tone="white">
            <h2 id="messengers" className="scroll-mt-[112px] text-[23px] font-bold text-ink">Messencerlər və sosial şəbəkələr</h2>
            <p className="text-[15px] text-muted">Sifariş nömrənizi yazın, operator çat vasitəsilə kömək etsin.</p>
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
            <h2 id="app" className="scroll-mt-[112px] text-[23px] font-bold text-ink">Mobil tətbiq</h2>
            <p className="text-[15px] text-muted">
              Sifariş verin, kuryeri izləyin, ünvanları yadda saxlayın. Tətbiq mağazalarda yayımlanana qədər bütün imkanlar saytda və{" "}
              <Link href="/dashboard" className="text-link">şəxsi kabinetdə</Link> mövcuddur.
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
