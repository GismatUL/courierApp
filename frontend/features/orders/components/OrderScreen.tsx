"use client";
import { useEffect, useMemo, useRef, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import clsx from "clsx";
import { BoxField } from "@/components/ui/BoxField";
import { BakuMap } from "@/components/ui/BakuMap";
import { OrderMobile } from "@/features/orders/components/OrderMobile";
import { Container } from "@/components/ui/Container";
import { FigmaIcon } from "@/components/ui/FigmaIcon";
import { btn } from "@/components/ui/Button";
import { azn, num } from "@/lib/format";
import { VEHICLES, type Vehicle } from "@/features/pricing/vehicles";
import { amount, extraTag, insuredUpTo, maxKgOf, useQuote, useTariffs, vehicleOptions } from "@/features/pricing/quote";
import { ApiError, apiSend, errorText } from "@/lib/api/client";
import { payOrder } from "@/features/payments/api";
import type { Order } from "@/lib/api/types";
import { useI18n } from "@/lib/i18n";
import { emptyPoint, saveDraft, takeDraft, type Point } from "@/features/orders/orderDraft";
import { input, SAMPLE } from "@/features/orders/orderForm";
import { PointCard } from "@/features/orders/components/PointCard";
import { StepCard } from "@/features/orders/components/StepCard";
import { OrderPlaced } from "@/features/orders/components/OrderPlaced";

/* Figma frame "02 · Sifariş yarat" (2:20231). Sample values from the design are used as placeholders. */

const SAMPLE_KM = 5.5;
const EXTRAS = [
  { key: "doorToDoor", label: "Qapıdan qapıya", price: "+1,00 ₼" },
  { key: "loaders", label: "Yükdaşıyan köməkçi", price: "+8,00 ₼-dən" },
  { key: "thermalBag", label: "Termoçanta", price: "+1,50 ₼" },
  { key: "sms", label: "Alıcıya SMS bildiriş", price: "Pulsuz" },
] as const;
const PAYMENTS = [["cash", "Nağd"], ["card", "Bank kartı"], ["balance", "Balans"]] as const;

export function OrderScreen() {
  const [vehicle, setVehicle] = useState<Vehicle>("car");
  const [mode, setMode] = useState<"fast" | "scheduled">("fast");
  const [points, setPoints] = useState<Point[]>([emptyPoint(), emptyPoint()]);
  const [weight, setWeight] = useState(5);
  const [what, setWhat] = useState("");
  const [declared, setDeclared] = useState("");
  const [extras, setExtras] = useState({ doorToDoor: true, loaders: 0, thermalBag: false, sms: true });
  const [payment, setPayment] = useState<"cash" | "card" | "balance">("cash");
  const [promo, setPromo] = useState("");
  const [appliedPromo, setAppliedPromo] = useState("");
  const [placed, setPlaced] = useState<Order | null>(null);
  const [placing, setPlacing] = useState(false);
  const [placeError, setPlaceError] = useState("");
  const router = useRouter();
  // One key per filled-in form: a double click or a retry after a lost response does not create a second order.
  const idempotencyKey = useRef("");

  // A form left for the login page, or a past order repeated from the dashboard, comes back filled in.
  useEffect(() => {
    const draft = takeDraft();
    if (!draft) return;
    setVehicle(draft.vehicle); setMode(draft.mode); setPoints(draft.points); setWeight(draft.weight); setWhat(draft.what);
    setDeclared(draft.declared); setExtras(draft.extras); setPayment(draft.payment); setPromo(draft.promo); setAppliedPromo(draft.appliedPromo);
  }, []);

  // Priced by the API; until addresses are typed the design's sample route is quoted.
  const { lang } = useI18n();
  const declaredValue = parseFloat(declared.replace(",", ".")) || 100;
  const quoteInput = useMemo(() => ({
    vehicle, mode, weight, declared_value: declaredValue, promo: appliedPromo || undefined,
    stops: points.map((p, i) => ({ address: p.address.trim() || SAMPLE[Math.min(i, 1)].address })),
    extras: { door_to_door: extras.doorToDoor, loaders: extras.loaders, thermal_bag: extras.thermalBag, sms: extras.sms },
  }), [vehicle, mode, weight, declaredValue, appliedPromo, points, extras]);
  const { quote, error: quoteError } = useQuote(quoteInput, lang);
  const km = quote?.distance_km ?? SAMPLE_KM;
  const price = { lines: (quote?.lines ?? []).map((l) => ({ label: l.label, amount: amount(l.amount) })), total: amount(quote?.total) };
  const promoNote = quote?.promo ? (quote.promo.applied ? "Promokod tətbiq edildi." : (quote.promo.message ?? "")) : "";
  const update = (i: number, p: Partial<Point>) => setPoints((ps) => ps.map((x, j) => (j === i ? { ...x, ...p } : x)));
  const tariffs = useTariffs();
  const maxKg = maxKgOf(tariffs, vehicle);
  // The admin may lower a limit: keep the slider inside it.
  useEffect(() => { setWeight((w) => Math.min(w, maxKg)); }, [maxKg]);
  const extraList = EXTRAS.flatMap((x) => {
    const tag = extraTag(tariffs, x.key, x.price);
    return tag === null ? [] : [{ ...x, price: tag }];
  });
  const insured = insuredUpTo(tariffs);
  const vehicles = vehicleOptions(tariffs);
  // A vehicle switched off in the admin (e.g. a repeated old order) falls back to the first one offered.
  const offered = vehicles.some((o) => o.vehicle === vehicle);
  useEffect(() => { if (!offered) setVehicle(vehicles[0].vehicle); }, [offered, vehicles]);
  const from = points[0].address.split(",")[0] || SAMPLE[0].short;
  const to = points[points.length - 1].address.split(",")[0] || SAMPLE[1].short;

  const placeOrder = async () => {
    if (points.some((p) => !p.address.trim())) return setPlaceError("Bütün ünvanları daxil edin.");
    setPlacing(true);
    setPlaceError("");
    idempotencyKey.current ||= crypto.randomUUID();
    try {
      const order = await apiSend<Order>("POST", "/orders", {
        vehicle, mode, weight, contents: what || null, declared_value: declaredValue, payment_method: payment, promo: appliedPromo || undefined,
        extras: quoteInput.extras,
        stops: points.map((p) => ({
          address: p.address.trim(), time_window: p.window || null, contact_name: p.name || null, contact_phone: p.phone || null,
          entrance: p.entry || null, note: p.notes || null, cash_amount: p.cash ? parseFloat(p.cashAmount.replace(",", ".")) || 0 : 0,
        })),
      }, lang, { "Idempotency-Key": idempotencyKey.current });
      setPlaced(order);
      // Card: straight on to the checkout; if that fails, the confirmation offers "Ödə" again.
      if (order.can_pay) await payOrder(order.tracking_id, lang).catch((e) => setPlaceError(errorText(e, lang)));
    } catch (e) {
      if (e instanceof ApiError && e.status === 401) {
        // Sign in first; the form is kept in this tab and restored on return.
        saveDraft({ vehicle, mode, points, weight, what, declared, extras, payment, promo, appliedPromo });
        try {
          sessionStorage.setItem("after-login", "/order");
        } catch {}
        router.push("/login");
        return;
      }
      setPlaceError(errorText(e, lang));
    } finally {
      setPlacing(false);
    }
  };

  if (placed)
    return <OrderPlaced order={placed} error={placeError} onPay={() => payOrder(placed.tracking_id, lang).catch((e) => setPlaceError(errorText(e, lang)))} />;

  return (
    <>
    <OrderMobile
      vehicle={vehicle} vehicles={vehicles} setVehicle={(v) => { setVehicle(v); setWeight((w) => Math.min(w, maxKgOf(tariffs, v))); }}
      mode={mode} setMode={setMode}
      points={points} update={update} addPoint={() => setPoints((ps) => [...ps, emptyPoint()])} removePoint={(i) => setPoints((ps) => ps.filter((_, j) => j !== i))}
      weight={weight} setWeight={setWeight} maxKg={maxKg} insured={insured}
      what={what} setWhat={setWhat} declared={declared} setDeclared={setDeclared}
      extras={extras} extraPrices={Object.fromEntries(extraList.map((x) => [x.key, x.price]))} toggleExtra={(k) => setExtras((e) => (k === "loaders" ? { ...e, loaders: e.loaders ? 0 : 1 } : { ...e, [k]: !e[k] }))}
      payment={payment} setPayment={setPayment}
      promo={promo} setPromo={setPromo} applyPromo={() => setAppliedPromo(promo)} promoNote={promoNote} quoteError={quoteError}
      km={km} lines={price.lines} total={price.total} from={from} to={to}
      onSubmit={placeOrder} placing={placing} placeError={placeError}
    />
    <div className="hidden bg-surface lg:block">
      <Container className="flex flex-col gap-7 pb-16 pt-10 leading-[1.4]">
        <p className="whitespace-pre text-[13px] font-medium text-muted">
          <Link href="/" className="hover:text-ink">Ana səhifə</Link>{"  /  "}Yeni sifariş
        </p>
        <div className="flex flex-col gap-4 md:flex-row md:items-start">
          <h1 className="text-[32px] font-bold text-ink md:w-[850px] md:shrink-0 md:text-[40px]">Yeni çatdırılma sifarişi</h1>
          <a href="tel:+994124000000" className="whitespace-pre text-sm font-semibold text-link">{"Sualınız var?  09:00–19:00 dəstək  ↗"}</a>
        </div>
        <ol className="grid gap-4 md:grid-cols-3 md:items-start">
          {["Marşrut və bağlama", "Ödəniş", "Təsdiq"].map((s, i) => (
            <li key={s} className={clsx("whitespace-pre rounded-3xl p-4 text-[15px] font-semibold", i === 0 ? "bg-brand-surface text-link" : "bg-card text-muted")} aria-current={i === 0 ? "step" : undefined}>
              {`${i + 1}  ${s}`}
            </li>
          ))}
        </ol>

        <form
          onSubmit={(e) => { e.preventDefault(); placeOrder(); }}
          className="flex flex-col gap-8 lg:flex-row lg:items-start"
        >
          <div className="flex min-w-0 flex-col gap-6 lg:w-[840px] lg:min-w-0 lg:shrink">
            {/* 01 · Transport and timing 2:21271 */}
            <StepCard title="01  Nə ilə və nə vaxt?">
              <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                {vehicles.map(({ vehicle: v, capacity }) => (
                  <button
                    type="button"
                    key={v}
                    aria-pressed={vehicle === v}
                    onClick={() => { setVehicle(v); setWeight((w) => Math.min(w, maxKgOf(tariffs, v))); }}
                    className={clsx("flex flex-col items-start gap-3 rounded-xl border p-5 text-left", vehicle === v ? "border-brand-500 bg-brand-surface" : "border-line bg-card")}
                  >
                    <FigmaIcon name={v} />
                    <span className="text-[15px] font-semibold text-ink">{VEHICLES[v].label}</span>
                    <span className="text-[13px] text-muted">{capacity}</span>
                  </button>
                ))}
              </div>
              <div className="grid gap-4 sm:grid-cols-2">
                {([["fast", "Sürətli", "İndi · təxmini 30–60 dəqiqə"], ["scheduled", "Planlı", "4 saatlıq interval · daha sərfəli"]] as const).map(([m, t, d]) => (
                  <button
                    type="button"
                    key={m}
                    aria-pressed={mode === m}
                    onClick={() => setMode(m)}
                    className={clsx("flex flex-col items-start gap-5 rounded-3xl p-5 text-left", mode === m ? "bg-brand-surface" : "bg-surface")}
                  >
                    <span className={clsx("whitespace-pre text-lg font-semibold", mode === m ? "text-link" : "text-ink")}>{`${mode === m ? "●" : "○"}  ${t}`}</span>
                    <span className="text-sm text-muted">{d}</span>
                  </button>
                ))}
              </div>
              <p className="text-[13px] text-muted">Planlı vaxt nümunəsi: 15 noyabr, 10:00–14:00</p>
            </StepCard>

            {/* 02 · Route details 2:21294 */}
            <StepCard title="02  Marşrut">
              <p className="text-sm text-muted">Bir götürülmə nöqtəsi, istədiyiniz qədər çatdırılma ünvanı.</p>
              {points.map((p, i) => (
                <PointCard key={i} index={i} point={p} onChange={(x) => update(i, x)} onRemove={i > 1 ? () => setPoints((ps) => ps.filter((_, j) => j !== i)) : undefined} />
              ))}
              <button type="button" onClick={() => setPoints((ps) => [...ps, emptyPoint()])} className={btn("soft", "lg", "w-full whitespace-pre")}>
                {"+  Çatdırılma ünvanı əlavə et"}
              </button>
              <p className="text-[13px] text-muted">Əlavə dayanacaqların sayı məhdud deyil. Qiymət marşruta görə yenilənir.</p>
            </StepCard>

            {/* 03 · Parcel and insurance 2:21354 */}
            <StepCard title="03  Nə göndərirsiniz?">
              <div className="grid gap-4 sm:grid-cols-[480fr_296fr]">
                <BoxField label="Bağlamanın tərkibi" normalCase><input className={input} value={what} onChange={(e) => setWhat(e.target.value)} placeholder="Geyim · 1 bağlama" /></BoxField>
                <BoxField label="Bəyan edilmiş dəyər" normalCase><input className={input} inputMode="decimal" value={declared} onChange={(e) => setDeclared(e.target.value)} placeholder="100,00 ₼" /></BoxField>
              </div>
              <label htmlFor="weight" className="whitespace-pre text-base font-semibold text-ink">
                {"Bağlamanın çəkisi                                                  "}{weight} kq
              </label>
              <input
                id="weight"
                type="range"
                min={1}
                max={maxKg}
                value={weight}
                onChange={(e) => setWeight(+e.target.value)}
                className="figma-range"
                style={{ ["--pct" as string]: `${((weight - 1) / (maxKg - 1)) * 100}%` }}
              />
              <p className="whitespace-pre text-xs text-muted">{`1 kq                                                                                           ${maxKg} kq`}</p>
              <a href="#" className="whitespace-pre text-[13px] font-medium text-link">{`✓  ${insured} ₼-dək bəyan edilmiş dəyər daxildir. Sığorta şərtləri  ↗`}</a>
            </StepCard>

            {/* 04 · Extras 2:21368 */}
            <StepCard title="04  Əlavə xidmətlər">
              {extraList.map((x) => {
                const on = x.key === "loaders" ? extras.loaders > 0 : extras[x.key];
                const toggle = () => setExtras((e) => (x.key === "loaders" ? { ...e, loaders: e.loaders ? 0 : 1 } : { ...e, [x.key]: !e[x.key] }));
                return (
                  <label key={x.key} className="flex cursor-pointer items-center gap-3 text-sm">
                    <span className="flex flex-1 items-center gap-2 text-muted">
                      <input type="checkbox" checked={on} onChange={toggle} className="h-3.5 w-3.5 accent-muted" />
                      {x.label}
                    </span>
                    <span className="w-[110px] text-right font-semibold text-ink">{x.price}</span>
                  </label>
                );
              })}
            </StepCard>

            {/* 05 · Payment 2:21390 */}
            <StepCard title="05  Ödəniş">
              <div className="grid gap-3 sm:grid-cols-3" role="radiogroup" aria-label="Ödəniş üsulu">
                {PAYMENTS.map(([k, l]) => (
                  <button
                    type="button"
                    role="radio"
                    aria-checked={payment === k}
                    key={k}
                    onClick={() => setPayment(k)}
                    className={clsx("whitespace-pre rounded-3xl p-[18px] text-left text-[15px] font-semibold", payment === k ? "bg-brand-surface text-link" : "bg-surface text-ink")}
                  >
                    {`${payment === k ? "●" : "○"}  ${l}`}
                  </button>
                ))}
              </div>
              <p className="whitespace-pre text-sm text-muted">Ödənişi göndərən edir. <button type="button" className="hover:text-ink">{"Ödəyicini dəyiş  ↗"}</button></p>
              <div className="grid gap-4 sm:grid-cols-[556fr_220fr]">
                <BoxField label="Promokod" normalCase><input className={input} value={promo} onChange={(e) => setPromo(e.target.value)} placeholder="Promokodu daxil edin" /></BoxField>
                <button type="button" onClick={() => setAppliedPromo(promo)} className={btn("soft", "lg", "self-start")}>Tətbiq et</button>
              </div>
              {promoNote && <p role="status" className={clsx("-mt-3 text-[13px] font-semibold", quote?.promo?.applied ? "text-emerald-600" : "text-brand-500")}>{promoNote}</p>}
              <p className="text-[13px] text-muted">Sifariş verərək istifadə şərtləri və məxfilik siyasəti ilə razılaşırsınız.</p>
            </StepCard>
          </div>

          {/* Sticky price summary 2:21270 */}
          <aside className="flex flex-col gap-5 lg:sticky lg:top-[118px] lg:w-[440px] lg:min-w-0 lg:shrink lg:self-start">
            <div className="flex flex-col gap-5 rounded-3xl bg-card p-6">
              <h2 className="text-2xl font-bold text-ink">Sifarişiniz</h2>
              <BakuMap width={392} className="max-w-full" />
              <p className="whitespace-pre text-[15px] font-semibold text-ink">{`${from}  →  ${to}`}</p>
              <p className="whitespace-pre text-[13px] text-muted">{`${num(km, 1)} km  ·  ${VEHICLES[vehicle].label}  ·  1 bağlama`}</p>
              <span className="w-[190px] rounded-xl bg-brand-surface p-2.5 text-[13px] font-semibold text-link">
                {mode === "fast" ? "Sürətli · 30–60 dəq" : "Planlı · 4 saat"}
              </span>
              {price.lines.map((l) => (
                <div key={l.label} className="flex gap-3 text-sm">
                  <span className="flex-1 text-muted">{l.label}</span>
                  <span className="w-[110px] text-right font-semibold text-ink">{azn(l.amount)}</span>
                </div>
              ))}
              <div className="flex gap-3 text-sm">
                <span className="flex-1 text-muted">Sığorta və SMS</span>
                <span className="w-[110px] text-right font-semibold text-ink">Daxildir</span>
              </div>
              <div className="flex gap-3 text-sm font-bold text-ink">
                <span className="flex-1">Cəmi</span>
                <span className="w-[110px] text-right">{azn(price.total)}</span>
              </div>
              <p className="text-[42px] font-bold text-ink">{azn(price.total)}</p>
              {quoteError && <p role="alert" className="-mt-2 text-sm font-semibold text-brand-500">{quoteError}</p>}
              <button type="submit" disabled={placing} aria-busy={placing} className={btn("accent", "lg", "w-full whitespace-pre")}>{`Sifariş et · ${azn(price.total)}  →`}</button>
              {placeError && <p role="alert" className="-mt-2 text-sm font-semibold text-brand-500">{placeError}</p>}
              <p className="text-xs text-muted">Qiymət ünvan və xidmətlərə görə yenilənir.<br />Nümunə hesablama.</p>
            </div>
            <div className="flex flex-col gap-5 rounded-3xl bg-brand-surface p-6">
              <p className="whitespace-pre text-[17px] font-semibold text-link">{"✓  Təhlükəsiz çatdırılma"}</p>
              <p className="text-sm text-muted">Kuryer məlumatları sifariş təsdiqindən sonra görünəcək. Bağlamanı canlı izləyə biləcəksiniz.</p>
            </div>
          </aside>
        </form>
      </Container>
    </div>
    </>
  );
}
