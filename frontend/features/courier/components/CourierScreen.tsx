"use client";
import { FaqSign, faqSummary } from "@/components/ui/Faq";
import { useState } from "react";
import { HeroIllustration } from "@/components/ui/Illustrations";
import { BoxField } from "@/components/ui/BoxField";
import { Band, H2 } from "@/components/ui/Section";
import { Container } from "@/components/ui/Container";
import { LinkButton } from "@/components/ui/Button";
import { SelectChevron } from "@/components/ui/Chevron";
import { num } from "@/lib/format";
import { Lines } from "@/components/ui/Lines";
import { copy, fill, toNumber, type Texts } from "@/lib/texts";

/* Figma frame "06 · Kuryer ol" (2:20249). Texts and the calculator's hourly rates: Səhifə mətnləri › Kuryer ol. */

// [city · vehicle, AZN per hour]
const RATES = [["Bakı · Piyada", "4"], ["Bakı · Avtomobil", "5.5"], ["Bakı · Yük maşını", "8"], ["Sumqayıt · Avtomobil", "5"], ["Gəncə · Avtomobil", "5"]];
const REQUIREMENTS = [
  ["18 yaş və şəxsiyyət vəsiqəsi", "Qeydiyyatda məlumatlarını təsdiqlə."],
  ["Smartfon və internet", "Sifarişləri tətbiqdən qəbul et və idarə et."],
  ["İstədiyin nəqliyyat", "Piyada başla və ya şəxsi avtomobilindən istifadə et."],
];
const PAYOUT_POINTS = ["Hər sifarişin qiyməti əvvəlcədən görünür", "Çıxarış şərtləri tətbiqdə şəffaf göstərilir", "Dəstək komandası 24/7 yanındadır"];
const FAQ = [
  ["Təcrübə tələb olunur?", "Xeyr. Tətbiq sizə hər addımda kömək edəcək."],
  ["Öz iş saatlarımı seçə bilərəm?", "Bəli. Uyğun sifarişləri istədiyiniz vaxt qəbul edin."],
  ["Hansı şəhərlərdə kuryer ola bilərəm?", "Bütün Azərbaycan üzrə qeydiyyat açıqdır. Aktiv sifarişlər şəhərə görə dəyişir."],
  ["Qazancımı necə alıram?", "Təsdiqlənmiş qazancı tətbiqdəki qaydalara uyğun bank hesabınıza çıxara bilərsiniz."],
];
const select = "w-full cursor-pointer appearance-none bg-transparent text-[15px] font-semibold text-ink outline-none";
const amount = (n: number) => (Number.isInteger(n) ? String(n) : num(n));

export function CourierScreen({ texts = {} }: { texts?: Texts }) {
  const t = copy(texts);
  const rates = t.rows("courier_rates", RATES, 2)
    .map(([label, rate]) => ({ label, rate: toNumber(rate) }))
    .filter((r) => r.label && Number.isFinite(r.rate) && r.rate > 0);
  const [hours, setHours] = useState(6);
  const [days, setDays] = useState(5);
  const [rateIndex, setRateIndex] = useState(rates.length > 1 ? 1 : 0);
  const rate = rates[rateIndex]?.rate ?? 0;
  const weekly = hours * days * rate;
  const heroButton = t.s("courier_hero_button", "Qazanmağa başla");
  const heroTags = t.s("courier_hero_tags", "10 dəqiqəyə onlayn qeydiyyat  ·  Sərbəst qrafik");
  const formula = t.s("courier_calc_formula", "Nümunə: {hours} saat × {days} gün × {rate} ₼ / saat");
  const requirements = t.rows("courier_requirements", REQUIREMENTS, 2);
  const faq = t.rows("courier_faq", FAQ, 2);
  const todayButton = t.s("courier_today_button", "İndi qeydiyyatdan keç");

  return (
    <>
      {/* Courier hero 2:20251 */}
      <section className="bg-brand-surface">
        <Container className="flex flex-col gap-6 py-[72px] leading-[1.4] lg:flex-row lg:items-start">
          <div className="flex flex-col items-start gap-4 lg:w-[680px] lg:min-w-0 lg:shrink">
            <p className="text-xs font-bold text-link">{t.s("courier_hero_eyebrow", "AZƏRBAYCANIN HƏR YERİNDƏ KURYER OL")}</p>
            <h1 className="text-[40px] font-bold text-ink md:text-[60px]"><Lines text={t.s("courier_hero_title", "Şəhər hərəkətdə.\nQazanc səndə.")} /></h1>
            <p className="text-[19px] text-muted">{t.s("courier_hero_text", "Piyada, avtomobillə və ya yük maşını ilə çatdır. Öz qrafikini qur, hər gün qazan.")}</p>
            {heroButton && <LinkButton href="/courier/signup" variant="accent" size="lg" className="w-full max-w-[320px]">{heroButton}&nbsp;&nbsp;↗</LinkButton>}
            {heroTags && <p className="whitespace-pre-wrap text-sm font-medium text-ink">{heroTags}</p>}
          </div>
          <div className="lg:h-[410px] lg:w-[608px] lg:min-w-0 lg:shrink">
            <HeroIllustration set="courier-hero" className="mx-auto w-full max-w-[560px] lg:ml-5" />
          </div>
        </Container>
      </section>

      {/* Earnings calculator 2:20252 */}
      {rates.length > 0 && (
        <Band className="py-16 leading-[1.4]">
          <H2>{t.s("courier_calc_title", "Vaxtını seç. Qazancını gör.")}</H2>
          <div className="flex flex-col gap-6 lg:flex-row lg:items-start">
            <div className="flex flex-col gap-5 rounded-3xl bg-surface p-8 lg:w-[760px] lg:min-w-0 lg:shrink">
              <div className="grid gap-4 sm:grid-cols-2">
                <BoxField label="Gündə neçə saat?" normalCase>
                  <SelectChevron>
                    <select className={`${select} pr-6`} value={hours} onChange={(e) => setHours(+e.target.value)}>
                      {[2, 4, 6, 8, 10, 12].map((h) => <option key={h} value={h}>{`${h} saat`}</option>)}
                    </select>
                  </SelectChevron>
                </BoxField>
                <BoxField label="Həftədə neçə gün?" normalCase>
                  <SelectChevron>
                    <select className={`${select} pr-6`} value={days} onChange={(e) => setDays(+e.target.value)}>
                      {[1, 2, 3, 4, 5, 6, 7].map((d) => <option key={d} value={d}>{`${d} gün`}</option>)}
                    </select>
                  </SelectChevron>
                </BoxField>
              </div>
              <BoxField label="Şəhər və nəqliyyat" normalCase>
                <SelectChevron>
                  <select className={`${select} pr-6`} value={rateIndex} onChange={(e) => setRateIndex(+e.target.value)}>
                    {rates.map((r, i) => <option key={r.label} value={i}>{r.label}</option>)}
                  </select>
                </SelectChevron>
              </BoxField>
              {formula && <p className="text-sm text-muted">{fill(formula, { hours, days, rate: num(rate) })}</p>}
            </div>
            <div className="flex flex-col gap-5 rounded-3xl bg-brand-500 p-8 text-white lg:w-[528px] lg:min-w-0 lg:shrink" aria-live="polite">
              <p className="text-xs font-bold">{t.s("courier_calc_result", "TƏXMİNİ HƏFTƏLİK QAZANC")}</p>
              <p className="text-[48px] font-bold md:text-[64px]">{amount(weekly)} ₼</p>
              <p className="text-sm">{t.s("courier_calc_note", "Gəlir sifariş sayı, məsafə və işlədiyiniz vaxtdan asılıdır. Nümunə hesablama, zəmanətli qazanc deyil.")}</p>
            </div>
          </div>
        </Band>
      )}

      {/* Requirements 2:20253 */}
      {requirements.length > 0 && (
        <Band tone="subtle" className="py-16 leading-[1.4]">
          <H2>{t.s("courier_req_title", "Başlamaq üçün nə lazımdır?")}</H2>
          <div className="grid gap-6 md:grid-cols-3 md:items-start">
            {requirements.map(([title, text], i) => (
              <div key={title} className="flex flex-col gap-5 rounded-3xl bg-card p-6">
                <p className="text-[40px] font-bold text-link">{String(i + 1).padStart(2, "0")}</p>
                <h3 className="text-[23px] font-bold text-ink">{title}</h3>
                <p className="text-base text-muted">{text}</p>
              </div>
            ))}
          </div>
        </Band>
      )}

      {/* Payouts 2:20254 */}
      <Band className="py-16 leading-[1.4]">
        <div className="flex flex-col gap-6 lg:flex-row lg:items-start">
          <div className="flex flex-col gap-4 lg:w-[780px] lg:min-w-0 lg:shrink">
            <H2><Lines text={t.s("courier_payout_title", "Gündəlik qazanc.\nAydın hesablaşma.")} /></H2>
            <p className="text-lg text-muted">{t.s("courier_payout_text", "Tamamlanmış çatdırılmaları və balansını tətbiqdən izlə. Qazancını qeyd etdiyin bank hesabına çıxar.")}</p>
            {t.list("courier_payout_points", PAYOUT_POINTS).map((x) => (
              <p key={x} className="whitespace-pre-wrap text-base font-medium text-ink">{`✓  ${x}`}</p>
            ))}
          </div>
          <div className="flex flex-col gap-5 rounded-3xl bg-amber-surface p-8 text-ink lg:w-[508px] lg:min-w-0 lg:shrink">
            <p className="text-xs font-bold">{t.s("courier_today_label", "BUGÜNKÜ QAZANC")}</p>
            <p className="text-[50px] font-bold">{t.s("courier_today_amount", "38,50 ₼")}</p>
            <p className="text-sm">{t.s("courier_today_note", "7 tamamlanmış çatdırılma · nümunə")}</p>
            {todayButton && <LinkButton href="/courier/signup" variant="accent" size="lg" className="w-full">{todayButton}</LinkButton>}
          </div>
        </div>
      </Band>

      {/* Courier FAQ 2:20255 — all answers shown, as in the design */}
      <Band tone="subtle" className="py-16 leading-[1.4]">
        {faq.length > 0 && <h2 className="text-[30px] font-bold text-ink md:text-[36px]">{t.s("courier_faq_title", "İlk sifarişdən əvvəl")}</h2>}
        {faq.map(([q, a]) => (
          <details key={q} open className="group rounded-3xl bg-card p-6">
            <summary className={`${faqSummary} text-lg`}>
              <span>{q}</span>
              <FaqSign />
            </summary>
            <p className="mt-5 text-[15px] text-muted">{a}</p>
          </details>
        ))}
        {heroButton && <LinkButton href="/courier/signup" variant="accent" size="lg" className="w-full max-w-[320px]">{heroButton}&nbsp;&nbsp;↗</LinkButton>}
      </Band>
    </>
  );
}
