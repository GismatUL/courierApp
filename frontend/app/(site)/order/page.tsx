"use client";
import { useEffect, useMemo, useRef, useState, type ReactNode } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import clsx from "clsx";
import { CheckCircle2 } from "lucide-react";
import { BoxField } from "@/components/PriceCalculator";
import { BakuMap } from "@/components/BakuMap";
import { OrderMobile } from "@/components/OrderMobile";
import { Container, FigmaIcon, btn } from "@/components/ui";
import { azn, num, VEHICLES, type Vehicle } from "@/lib/pricing";
import { amount, extraTag, insuredUpTo, maxKgOf, useQuote, useTariffs, vehicleOptions } from "@/lib/quote";
import { ApiError, apiSend, errorText, payOrder, type Order } from "@/lib/api";

import { useI18n } from "@/lib/i18n";
import { emptyPoint, saveDraft, takeDraft, type Point } from "@/lib/orderDraft";
import { COMPENSATION_NOTE, CONTENT_TYPES, MODES, MODE_HINT, WEIGHT_PRESETS, modeBadge, type Mode } from "@/lib/orderOptions";

/* Figma frame "02 · Sifariş yarat" (2:20231). Sample values from the design are used as placeholders. */

const SAMPLE = [
  { address: "Nizami küçəsi 203, Bakı", short: "Nizami küç. 203", window: "Bu gün, 14:00–14:15", name: "Rəşad Əliyev", phone: "+994 50 123 45 67", cash: "Kuryer məhsulun pulunu ödəsin" },
  { address: "Mərkəzi Bulvar küçəsi 5, Ağ Şəhər", short: "Ağ Şəhər", window: "Bu gün, 14:30–15:00", name: "Aysel Məmmədova", phone: "+994 55 765 43 21", cash: "Alıcıdan nağd ödəniş toplansın" },
];
const SAMPLE_KM = 5.5;
const EXTRAS = [
  { key: "doorToDoor", label: "Qapıdan qapıya", price: "+1,00 ₼" },
  { key: "loaders", label: "Yükdaşıyan köməkçi", price: "+8,00 ₼-dən" },
  { key: "thermalBag", label: "Termoçanta", price: "+1,50 ₼" },
  { key: "sms", label: "Alıcıya SMS bildiriş", price: "Pulsuz" },
] as const;
const PAYMENTS = [["cash", "Nağd"], ["card", "Bank kartı"], ["balance", "Balans"]] as const;

const input = "w-full bg-transparent text-[15px] font-semibold text-ink outline-none";

/** White step card: radius 24, p 24, gap 20, title 24/700. */
function StepCard({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="flex flex-col gap-5 rounded-3xl bg-card p-6 leading-[1.4]">
      <h2 className="whitespace-pre text-2xl font-bold text-ink">{title}</h2>
      {children}
    </section>
  );
}

function PointCard({ index, point, onChange, onRemove }: { index: number; point: Point; onChange: (p: Partial<Point>) => void; onRemove?: () => void }) {
  const pickup = index === 0;
  const s = SAMPLE[pickup ? 0 : 1];
  return (
    <div className="flex flex-col gap-5 rounded-3xl bg-surface p-5">
      <div className="flex items-start gap-3">
        <span className={clsx("w-11 shrink-0 rounded-4xl p-[14px] text-center text-[15px] font-semibold", pickup ? "bg-brand-500 text-white" : "bg-amber-500 text-white")}>
          {pickup ? "A" : String.fromCharCode(65 + index)}
        </span>
        <h3 className="flex-1 text-xl font-bold text-ink">{pickup ? "Götürülmə nöqtəsi" : "Çatdırılma nöqtəsi"}</h3>
        {onRemove && <button type="button" onClick={onRemove} className="text-sm font-semibold text-muted hover:text-rose-600">Sil</button>}
      </div>
      <BoxField label="Ünvan · xəritədə seç  ↗" normalCase className="[&>span]:whitespace-pre">
        <input className={input} value={point.address} onChange={(e) => onChange({ address: e.target.value })} placeholder={s.address} />
      </BoxField>
      <div className="grid gap-x-4 gap-y-5 sm:grid-cols-2">
        <BoxField label="Gün və vaxt aralığı" normalCase><input className={input} value={point.window} onChange={(e) => onChange({ window: e.target.value })} placeholder={s.window} /></BoxField>
        <BoxField label="Əlaqədar şəxs" normalCase><input className={input} value={point.name} onChange={(e) => onChange({ name: e.target.value })} placeholder={s.name} /></BoxField>
        <BoxField label="Telefon nömrəsi" normalCase><input className={input} type="tel" value={point.phone} onChange={(e) => onChange({ phone: e.target.value })} placeholder={s.phone} /></BoxField>
        <BoxField label="Giriş, mərtəbə, mənzil" normalCase><input className={input} value={point.entry} onChange={(e) => onChange({ entry: e.target.value })} placeholder="2-ci giriş, 3-cü mərtəbə, mənzil 12" /></BoxField>
      </div>
      <BoxField label="Kuryer üçün qeyd" normalCase><input className={input} value={point.notes} onChange={(e) => onChange({ notes: e.target.value })} placeholder="Gəlməzdən 5 dəqiqə əvvəl zəng edin" /></BoxField>
      {!pickup && (
        <label className="flex cursor-pointer items-center gap-2 text-sm font-medium text-ink">
          <input type="checkbox" disabled={point.cash} checked={!!point.contactless && !point.cash} onChange={() => onChange({ contactless: !point.contactless })} className="h-3.5 w-3.5 accent-brand-500" />
          {point.cash ? "Kontaktsız çatdırılma — nağd pul toplananda mümkün deyil" : "Kontaktsız çatdırılma — bağlamanı qapıya qoysun"}
        </label>
      )}
      <div className="flex flex-wrap items-center whitespace-pre text-sm font-medium text-ink">
        <button type="button" role="checkbox" aria-checked={point.cash} onClick={() => onChange({ cash: !point.cash })}>
          {`${point.cash ? "●" : "○"}  ${s.cash}`}
        </button>
        {"     Məbləğ: "}
        <input
          aria-label="Məbləğ"
          inputMode="decimal"
          disabled={!point.cash}
          value={point.cashAmount}
          onChange={(e) => onChange({ cashAmount: e.target.value })}
          placeholder="0,00"
          className="w-12 bg-transparent font-medium text-ink outline-none disabled:cursor-not-allowed"
        />
        ₼
      </div>
    </div>
  );
}

export default function OrderPage() {
  const [vehicle, setVehicle] = useState<Vehicle>("car");
  const [mode, setMode] = useState<Mode>("fast");
  const [points, setPoints] = useState<Point[]>([emptyPoint(), emptyPoint()]);
  const [weight, setWeight] = useState(5);
  const [what, setWhat] = useState("");
  const [declared, setDeclared] = useState("");
  const [fragile, setFragile] = useState(false);
  const [oversize, setOversize] = useState(false);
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
    setDeclared(draft.declared); setFragile(!!draft.fragile); setOversize(!!draft.oversize); setExtras(draft.extras); setPayment(draft.payment); setPromo(draft.promo); setAppliedPromo(draft.appliedPromo);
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
    if (mode === "exact" && !points[0].window.trim()) return setPlaceError("Dəqiq vaxt üçün götürülmə vaxtını yazın.");
    setPlacing(true);
    setPlaceError("");
    idempotencyKey.current ||= crypto.randomUUID();
    try {
      const order = await apiSend<Order>("POST", "/orders", {
        vehicle, mode, weight, contents: what || null, fragile, oversize, declared_value: declaredValue, payment_method: payment, promo: appliedPromo || undefined,
        extras: quoteInput.extras,
        stops: points.map((p) => ({
          address: p.address.trim(), time_window: p.window || null, contact_name: p.name || null, contact_phone: p.phone || null,
          entrance: p.entry || null, note: p.notes || null, cash_amount: p.cash ? parseFloat(p.cashAmount.replace(",", ".")) || 0 : 0,
          contactless: !!p.contactless && !p.cash,
        })),
      }, lang, { "Idempotency-Key": idempotencyKey.current });
      setPlaced(order);
      // Card: straight on to the checkout; if that fails, the confirmation offers "Ödə" again.
      if (order.can_pay) await payOrder(order.tracking_id, lang).catch((e) => setPlaceError(errorText(e, lang)));
    } catch (e) {
      if (e instanceof ApiError && e.status === 401) {
        // Sign in first; the form is kept in this tab and restored on return.
        saveDraft({ vehicle, mode, points, weight, what, declared, fragile, oversize, extras, payment, promo, appliedPromo });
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
    return (
      <Container className="py-20">
        <div className="mx-auto max-w-lg rounded-3xl bg-card p-8 text-center">
          <CheckCircle2 className="mx-auto text-emerald-500" size={56} />
          <h1 className="mt-4 text-[30px] font-bold leading-[1.4]">Sifariş qəbul edildi</h1>
          <p className="mt-2 text-muted">Sifariş nömrəsi <b className="text-ink">#{placed.tracking_id}</b> · {azn(amount(placed.total))}</p>
          <p className="mt-1 text-muted">
            {placed.can_pay ? "Kartla ödənişdən sonra kuryer təyin ediləcək." : `${placed.status.label}. İzləmə linkini alıcıya da göndərə bilərsiniz.`}
            {placed.payment_status === "paid" && " Məbləğ balansdan çıxıldı."}
          </p>
          {placeError && <p role="alert" className="mt-2 text-sm font-semibold text-brand-500">{placeError}</p>}
          {placed.can_pay && (
            <button type="button" onClick={() => payOrder(placed.tracking_id, lang).catch((e) => setPlaceError(errorText(e, lang)))} className={btn("accent", "lg", "mt-6 w-full")}>
              Kartla ödə&nbsp;&nbsp;→
            </button>
          )}
          <Link href={`/tracking?id=${placed.tracking_id}`} className={btn(placed.can_pay ? "soft" : "accent", "lg", placed.can_pay ? "mt-3 w-full" : "mt-6 w-full")}>Sifarişi izlə&nbsp;&nbsp;→</Link>
          <Link href="/dashboard" className={btn("soft", "lg", "mt-3 w-full")}>Sifarişlərim</Link>
        </div>
      </Container>
    );

  return (
    <>
    <OrderMobile
      vehicle={vehicle} vehicles={vehicles} setVehicle={(v) => { setVehicle(v); setWeight((w) => Math.min(w, maxKgOf(tariffs, v))); }}
      mode={mode} setMode={setMode}
      points={points} update={update} addPoint={() => setPoints((ps) => [...ps, emptyPoint()])} removePoint={(i) => setPoints((ps) => ps.filter((_, j) => j !== i))}
      weight={weight} setWeight={setWeight} maxKg={maxKg} insured={insured}
      what={what} setWhat={setWhat} declared={declared} setDeclared={setDeclared}
      fragile={fragile} setFragile={setFragile} oversize={oversize} setOversize={setOversize}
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
              <div className="grid gap-4 sm:grid-cols-3">
                {MODES.map(({ mode: m, title: t, text: d }) => (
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
              <p className="text-[13px] text-muted">{MODE_HINT[mode]}</p>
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
              <div className="flex flex-wrap gap-2" aria-label="Nə göndərirsiniz?">
                {CONTENT_TYPES.map((c) => (
                  <button key={c} type="button" aria-pressed={what === c} onClick={() => setWhat(what === c ? "" : c)}
                    className={clsx("rounded-xl px-3 py-2 text-[13px] font-semibold", what === c ? "bg-brand-surface text-link" : "bg-surface text-ink")}>
                    {c}
                  </button>
                ))}
              </div>
              <div className="flex flex-wrap gap-4 text-sm font-medium text-ink">
                <label className="flex cursor-pointer items-center gap-2"><input type="checkbox" checked={fragile} onChange={() => setFragile(!fragile)} className="h-3.5 w-3.5 accent-brand-500" />Kövrək bağlama</label>
                <label className="flex cursor-pointer items-center gap-2"><input type="checkbox" checked={oversize} onChange={() => setOversize(!oversize)} className="h-3.5 w-3.5 accent-brand-500" />İri ölçülü (çantaya sığmır)</label>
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
              <div className="flex flex-wrap gap-2" aria-label="Çəki seçimi">
                {WEIGHT_PRESETS.filter((w) => w <= maxKg).map((w) => (
                  <button key={w} type="button" aria-pressed={weight === w} onClick={() => setWeight(w)}
                    className={clsx("rounded-xl px-3 py-2 text-[13px] font-semibold", weight === w ? "bg-brand-surface text-link" : "bg-surface text-ink")}>
                    {w} kq-dək
                  </button>
                ))}
              </div>
              <p className="whitespace-pre text-xs text-muted">{`1 kq                                                                                           ${maxKg} kq`}</p>
              <Link href="/terms#compensation" className="whitespace-pre text-[13px] font-medium text-link">{`✓  ${insured} ₼-dək bəyan edilmiş dəyər daxildir. Sığorta şərtləri  ↗`}</Link>
              <p className="text-[13px] text-muted">{COMPENSATION_NOTE}</p>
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
              <p className="text-[13px] text-muted">Sifariş verərək <Link href="/terms" className="text-link hover:underline">istifadə şərtləri</Link> və <Link href="/privacy" className="text-link hover:underline">məxfilik siyasəti</Link> ilə razılaşırsınız.</p>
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
                {modeBadge(mode)}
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
