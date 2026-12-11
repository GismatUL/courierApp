"use client";
import { useEffect, useState } from "react";
import { FaqSign, faqSummary } from "@/components/ui/Faq";
import { apiGet } from "@/lib/api/client";
import type { Tariffs } from "@/lib/api/types";
import clsx from "clsx";
import { Band } from "@/components/ui/Section";
import { LinkButton } from "@/components/ui/Button";
import { Chevron } from "@/components/ui/Chevron";
import { useI18n } from "@/lib/i18n";
import { usePlaces } from "@/lib/usePlaces";
import { azn, num } from "@/lib/format";
import { VEHICLES, type Vehicle } from "@/features/pricing/vehicles";
import { vehicleOptions } from "@/features/pricing/quote";
import { Lines } from "@/components/ui/Lines";
import { copy, toNumber, type Texts } from "@/lib/texts";

/* Figma frame "08 · Tariflər" (2:20261). Texts: Səhifə mətnləri › Tariflər; prices: Qiymətlər › Ümumi tariflər. */

const FAQ = [
  ["Qiymət nə vaxt dəyişə bilər?", "Ünvan, çəki, nəqliyyat və ya əlavə xidmətlər dəyişəndə qiymət yenidən hesablanır. Təsdiqlənmiş sifarişin qiyməti dəyişmir."],
  ["Sığorta qiymətə daxildirmi?", "Bəli. 100 ₼-dək bəyan edilmiş dəyər qiymətə daxildir."],
  ["Daimi biznes müştərilərinə endirim varmı?", "Bəli. Ayda 30 çatdırılmadan başlayaraq biznesinizə özəl tariflər təklif edirik."],
];

type Card = { key: Vehicle; label: string; capacity: string; base: number; perKm: number; perStop: number; perWaitMin: number; perKg: number };
const FALLBACK: Card[] = (Object.keys(VEHICLES) as Vehicle[]).map((key) => ({ key, ...VEHICLES[key] }));

export function PricingScreen({ texts = {} }: { texts?: Texts }) {
  const t = copy(texts);
  const { city, setCity, lang } = useI18n();
  const { places } = usePlaces();
  // Tariffs edited in the admin (GET /tariffs); the bundled copy shows until they load, if the API is down or has none.
  const [cards, setCards] = useState<Card[]>(FALLBACK);
  const [doorToDoor, setDoorToDoor] = useState(1);
  useEffect(() => {
    apiGet<Tariffs>("/tariffs", { lang })
      .then((tariffs) => {
        if (!tariffs.vehicles.length) return;
        setCards(tariffs.vehicles.map((v) => ({
          key: v.vehicle, label: VEHICLES[v.vehicle].label, capacity: vehicleOptions(tariffs).find((o) => o.vehicle === v.vehicle)?.capacity ?? VEHICLES[v.vehicle].capacity,
          base: +v.base, perKm: +v.per_km, perStop: +v.per_stop, perWaitMin: +v.per_wait_min, perKg: +v.per_kg,
        })));
        const extra = tariffs.extras.find((e) => e.code === "door_to_door");
        setDoorToDoor(extra ? +extra.price : 0);
      })
      .catch(() => {});
  }, [lang]);
  const note = t.s("pricing_hero_note", "");
  const faq = t.rows("pricing_faq", FAQ, 2);
  const footerNote = t.s("pricing_footer_note", "Yekun qiymət məsafə, çəki, nəqliyyat və əlavə xidmətlərdən asılıdır. Sifarişi təsdiqləməzdən əvvəl bütün xərcləri görəcəksiniz.");
  // The worked example follows the car tariff (or the first one) and the door-to-door extra.
  const sample = cards.find((c) => c.key === "car") ?? cards[0];
  const km = toNumber(t.s("pricing_example_km", "5.5"));
  const exampleKm = Number.isFinite(km) && km > 0 ? km : 5.5;
  const kmLabel = num(exampleKm, exampleKm % 1 ? 1 : 0);
  const example: [string, number][] = sample
    ? [["Başlanğıc", sample.base], [`${kmLabel} km × ${azn(sample.perKm)}`, exampleKm * sample.perKm], ...(doorToDoor > 0 ? [["Qapıdan qapıya", doorToDoor] as [string, number]] : [])]
    : [];
  return (
    <>
      {/* Pricing hero 2:20263 */}
      <Band tone="brand" className="py-16 leading-[1.4]">
        <h1 className="text-[40px] font-bold text-ink md:text-[56px]"><Lines text={t.s("pricing_hero_title", "Aydın tarif.\nSürprizsiz çatdırılma.")} /></h1>
        <p className="text-[19px] text-muted">{t.s("pricing_hero_text", "Məsafənizə, bağlamanıza və seçdiyiniz nəqliyyata uyğun qiymət.")}</p>
        <p className="whitespace-pre-wrap text-sm font-medium text-link">
          <label className="relative">
            <span aria-hidden className="whitespace-nowrap">{`${city}  `}<Chevron className="align-middle" /></span>
            <select aria-label="Şəhər" value={city} onChange={(e) => setCity(e.target.value)} className="absolute inset-0 cursor-pointer opacity-0">
              {places.map((c) => <option key={c}>{c}</option>)}
            </select>
          </label>
          {note && `   ·   ${note}`}
        </p>
      </Band>

      {/* Tariff cards 2:20264 */}
      <Band className="py-16 leading-[1.4]">
        <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-4 md:items-start">
          {cards.map((v) => {
            const featured = v.key === "car";
            return (
              <div key={v.key} className={clsx("flex flex-col gap-5 rounded-3xl p-7", featured ? "bg-brand-surface" : "bg-surface")}>
                <h2 className="text-[27px] font-bold text-ink">{v.label}</h2>
                <p className="text-sm font-medium text-muted">{v.capacity}</p>
                <p className="text-[46px] font-bold text-link">{azn(v.base)}</p>
                <p className="text-[13px] text-muted">başlanğıc qiymət</p>
                <dl className="flex flex-col text-base font-medium text-ink">
                  {([["Hər km", v.perKm], ["Əlavə dayanacaq", v.perStop], ["Gözləmə dəqiqəsi", v.perWaitMin], ["Əlavə kq", v.perKg]] as const).map(([l, n]) => (
                    <div key={l} className="flex justify-between gap-4"><dt>{l}</dt><dd className="tabular-nums">{azn(n)}</dd></div>
                  ))}
                </dl>
                <LinkButton href="/order" variant={featured ? "accent" : "soft"} size="lg" className="w-full">Qiyməti hesabla&nbsp;&nbsp;↗</LinkButton>
              </div>
            );
          })}
        </div>
      </Band>

      {/* Pricing explainer 2:20265 */}
      <Band tone="subtle" className="py-16 leading-[1.4]">
        <div className="flex flex-col gap-6 lg:flex-row lg:items-start">
          <div className="flex flex-col gap-4 lg:w-[760px] lg:min-w-0 lg:shrink">
            <h2 className="text-[30px] font-bold text-ink md:text-[36px]">{t.s("pricing_explainer_title", "Yekun qiymət necə yaranır?")}</h2>
            <p className="text-[17px] text-muted">{t.s("pricing_explainer_text", "Başlanğıc tarif + məsafə + əlavə xidmətlər. İlk 5 kq daxildir; əlavə çəki haqqı seçilmiş nəqliyyatın tutumu daxilində hesablanır.")}</p>
            <p className="text-[15px] text-muted">{t.s("pricing_explainer_note", "İlk 10 dəqiqə gözləmə pulsuzdur. Planlı 4 saatlıq interval daha sərfəli ola bilər. Şəhərlərarası sifarişlər ayrıca hesablanır.")}</p>
          </div>
          {sample && (
            <div className="flex flex-col gap-5 rounded-3xl bg-card p-8 lg:w-[528px] lg:min-w-0 lg:shrink">
              <h3 className="text-xl font-bold text-ink">{`${city} · ${sample.label} · ${kmLabel} km · 5 kq`}</h3>
              <dl className="flex flex-col text-[15px] font-medium text-ink md:text-[17px]">
                {example.map(([label, value]) => (
                  <div key={label} className="flex justify-between gap-6"><dt>{label}</dt><dd className="tabular-nums">{azn(value)}</dd></div>
                ))}
              </dl>
              <p className="flex justify-between gap-6 text-[22px] font-bold text-link md:text-[26px]">
                <span>Cəmi</span><span className="tabular-nums">{azn(example.reduce((sum, [, v]) => sum + v, 0))}</span>
              </p>
            </div>
          )}
        </div>
      </Band>

      {/* Pricing FAQ 2:20266 */}
      <Band className="py-16 leading-[1.4]">
        {faq.length > 0 && <h2 className="text-[30px] font-bold text-ink md:text-[36px]">{t.s("pricing_faq_title", "Tariflər haqqında")}</h2>}
        {faq.map(([q, a]) => (
          <details key={q} className="group rounded-3xl bg-surface p-6">
            <summary className={`${faqSummary} text-lg`}>
              <span>{q}</span>
              <FaqSign />
            </summary>
            <p className="mt-5 text-[15px] text-muted">{a}</p>
          </details>
        ))}
        {footerNote && <p className="text-[15px] text-muted">{footerNote}</p>}
      </Band>
    </>
  );
}
