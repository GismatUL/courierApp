"use client";
import { useState, type ReactNode } from "react";
import Link from "next/link";
import clsx from "clsx";
import { BoxField } from "@/components/ui/BoxField";
import { FigmaIcon } from "@/components/ui/FigmaIcon";
import { btn } from "@/components/ui/Button";
import { Chevron, SelectChevron } from "@/components/ui/Chevron";
import { PhoneInput } from "@/components/ui/PhoneInput";
import { azn, num } from "@/lib/format";
import { VEHICLES, type Vehicle } from "@/features/pricing/vehicles";
import { AddressInput } from "@/features/addresses/components/AddressInput";
import { RouteMap } from "@/features/orders/components/RouteMap";
import type { RouteLine } from "@/features/orders/useRoute";
import { COMPENSATION_NOTE, CONTENT_TYPES, MODES, MODE_HINT, WEIGHT_PRESETS, type Mode } from "@/features/orders/orderOptions";

/* Figma frame "12 · Mobil / Sifariş" (2:20294): app header 2:20295, form 2:20296, price sheet 2:20297. */

export type MobilePoint = { address: string; placeId?: string; window: string; name: string; phone: string; entry: string; notes: string; cash: boolean; cashAmount: string; contactless: boolean };
type Extras = { doorToDoor: boolean; loaders: number; thermalBag: boolean; sms: boolean };

export interface OrderMobileProps {
  vehicle: Vehicle; setVehicle: (v: Vehicle) => void;
  /** Vehicles offered, with capacity copy (`vehicleOptions()` in features/pricing/quote.ts). */
  vehicles: { vehicle: Vehicle; capacity: string }[];
  mode: Mode; setMode: (m: Mode) => void;
  points: MobilePoint[]; update: (i: number, p: Partial<MobilePoint>) => void; addPoint: () => void; removePoint: (i: number) => void;
  weight: number; setWeight: (n: number) => void; maxKg: number;
  /** Declared value included in the price, e.g. "100" (insurance rule from GET /api/v1/tariffs). */
  insured: string;
  what: string; setWhat: (s: string) => void; declared: string; setDeclared: (s: string) => void;
  fragile: boolean; setFragile: (b: boolean) => void; oversize: boolean; setOversize: (b: boolean) => void;
  extras: Extras; toggleExtra: (k: keyof Extras) => void;
  /** Price tag per extra from the admin price list; an extra without one is switched off and hidden. */
  extraPrices: Partial<Record<keyof Extras, string>>;
  payment: "cash" | "card" | "balance"; setPayment: (p: "cash" | "card" | "balance") => void;
  promo: string; setPromo: (s: string) => void; applyPromo: () => void;
  /** Result of the last promo check, and a quote failure (from POST /api/v1/quote). */
  promoNote?: string; quoteError?: string;
  km: number; lines: { label: string; amount: number }[]; total: number; from: string; to: string; route: RouteLine;
  /** The orderer's number, first in the form. */
  orderer: ReactNode;
  onSubmit: () => void; placing?: boolean; placeError?: string;
}

const input = "w-full bg-transparent text-[15px] font-semibold text-ink outline-none";
const SAMPLE = [
  { title: "A  Haradan götürək?", address: "Nizami küçəsi 203, Bakı", window: "Bu gün, 14:00–14:15", name: "Rəşad Əliyev", phone: "+994 50 123 45 67", cash: "Məhsulun pulunu ödə" },
  { title: "B  Hara çatdıraq?", address: "Mərkəzi Bulvar küç. 5, Ağ Şəhər", window: "Bu gün, 14:30–15:00", name: "Aysel Məmmədova", phone: "+994 55 765 43 21", cash: "Alıcıdan nağd pul topla" },
];
const EXTRAS: [keyof Extras, string][] = [
  ["doorToDoor", "Qapıdan qapıya         "],
  ["loaders", "Yükdaşıyan köməkçi    "],
  ["thermalBag", "Termoçanta                "],
  ["sms", "Alıcıya SMS                "],
];

/** Price-sheet rows use space-aligned text in the design (2:23045); known labels keep its exact spacing. */
const SHEET_LABELS: Record<string, string> = {
  "Başlanğıc tarif": "Başlanğıc                  ",
  "Qapıdan qapıya": "Qapıdan qapıya          ",
};
const sheetLabel = (label: string) => SHEET_LABELS[label] ?? (label.startsWith("Məsafə") ? "Məsafə                       " : `${label}    `);

const Card = ({ children }: { children: ReactNode }) => <section className="flex flex-col gap-4 rounded-[20px] bg-card p-5 leading-[1.4]">{children}</section>;

export function OrderMobile(p: OrderMobileProps) {
  const [sheetOpen, setSheetOpen] = useState(true);
  return (
    <div className="bg-surface text-ink lg:hidden">
      {/* App header 2:20295 */}
      <header className="sticky top-0 z-40 flex flex-col gap-6 bg-card px-5 py-6 leading-[1.4]">
        <div className="flex items-start gap-4">
          <Link href="/" className="w-[280px] whitespace-pre text-xl font-bold">{"←  Yeni sifariş"}</Link>
          <a href="tel:+994124000000" className="text-xs font-semibold text-link">Kömək</a>
        </div>
        <p className="whitespace-pre text-xs font-semibold text-link">{"1 Marşrut    →    2 Ödəniş    →    3 Təsdiq"}</p>
      </header>

      <form onSubmit={(e) => { e.preventDefault(); p.onSubmit(); }}>
        <div className="flex flex-col gap-6 px-5 py-6">
          {p.orderer}

          {/* Vehicle selection 2:22914 */}
          <Card>
            <h2 className="text-2xl font-bold">Nə ilə çatdıraq?</h2>
            <div className="grid grid-cols-2 gap-2">
              {p.vehicles.map(({ vehicle: v, capacity }) => (
                <button
                  key={v}
                  type="button"
                  aria-pressed={p.vehicle === v}
                  onClick={() => p.setVehicle(v)}
                  className={clsx("flex min-w-0 flex-col items-start gap-3 rounded-xl border p-5 text-left", p.vehicle === v ? "border-brand-500 bg-brand-surface" : "border-line bg-card")}
                >
                  <FigmaIcon name={v} />
                  <span className="text-[15px] font-semibold">{VEHICLES[v].label}</span>
                  <span className="text-[13px] text-muted">{capacity}</span>
                </button>
              ))}
            </div>
            <p className="text-[11px] text-muted">Piyada 15 kq · Moto 30 kq · Avto 200 kq · Yük 1 500 kq</p>
            <div className="grid grid-cols-3 gap-2">
              {MODES.map(({ mode: m, title: t, short: d }) => (
                <button key={m} type="button" aria-pressed={p.mode === m} onClick={() => p.setMode(m)} className={clsx("flex min-w-0 flex-col items-start gap-4 rounded-[20px] p-[14px] text-left", p.mode === m ? "bg-brand-surface" : "bg-surface")}>
                  <span className={clsx("text-[15px] font-semibold", p.mode === m ? "text-link" : "text-ink")}>{`${p.mode === m ? "●" : "○"} ${t}`}</span>
                  <span className="text-xs text-muted">{d}</span>
                </button>
              ))}
            </div>
            <p className="text-[13px] text-muted">{MODE_HINT[p.mode]}</p>
          </Card>

          {/* Route points 2:22938 / 2:22960 */}
          {p.points.map((pt, i) => {
            const s = SAMPLE[i === 0 ? 0 : 1];
            const title = i === 0 ? s.title : i === 1 ? s.title : `${String.fromCharCode(65 + i)}  Hara çatdıraq?`;
            return (
              <Card key={i}>
                <div className="flex items-start justify-between gap-2">
                  <h2 className="whitespace-pre text-[23px] font-bold">{title}</h2>
                  {i > 1 && <button type="button" onClick={() => p.removePoint(i)} className="text-sm font-semibold text-muted">Sil</button>}
                </div>
                <BoxField label="Ünvan (küçə və ev nömrəsi)" normalCase><AddressInput className={input} value={pt.address} onChange={(address, placeId) => p.update(i, { address, placeId })} placeholder={s.address} /></BoxField>
                <BoxField label="Tarix və vaxt aralığı" normalCase><input className={input} value={pt.window} onChange={(e) => p.update(i, { window: e.target.value })} placeholder={s.window} /></BoxField>
                <BoxField label="Əlaqədar şəxs" normalCase><input className={input} value={pt.name} onChange={(e) => p.update(i, { name: e.target.value })} placeholder={s.name} /></BoxField>
                <BoxField label="Telefon nömrəsi" normalCase><PhoneInput className={input} autoComplete="off" value={pt.phone} onChange={(phone) => p.update(i, { phone })} placeholder={s.phone} /></BoxField>
                <BoxField label="Giriş, mərtəbə, mənzil" normalCase><input className={input} value={pt.entry} onChange={(e) => p.update(i, { entry: e.target.value })} placeholder="2-ci giriş, mərtəbə 3, mənzil 12" /></BoxField>
                <BoxField label="Kuryerə qeyd" normalCase><input className={input} value={pt.notes} onChange={(e) => p.update(i, { notes: e.target.value })} placeholder="Gəlməzdən əvvəl zəng edin" /></BoxField>
                {i > 0 && !pt.cash && (
                  <button type="button" role="checkbox" aria-checked={!!pt.contactless} onClick={() => p.update(i, { contactless: !pt.contactless })} className="whitespace-pre text-left text-sm font-medium">
                    {`${pt.contactless ? "☑" : "☐"}  Kontaktsız çatdırılma`}
                  </button>
                )}
                <button type="button" role="checkbox" aria-checked={pt.cash} onClick={() => p.update(i, { cash: !pt.cash })} className="whitespace-pre text-left text-sm font-medium">
                  {`${pt.cash ? "●" : "○"}  ${s.cash}`}
                </button>
                <label className="flex text-[13px] text-muted">
                  Məbləğ:&nbsp;
                  <input aria-label="Məbləğ" inputMode="decimal" disabled={!pt.cash} value={pt.cashAmount} onChange={(e) => p.update(i, { cashAmount: e.target.value })} placeholder="0,00" className="w-10 bg-transparent outline-none" />
                  ₼
                </label>
              </Card>
            );
          })}
          <button type="button" onClick={p.addPoint} className={btn("soft", "lg", "w-full whitespace-pre")}>{"+  Çatdırılma ünvanı əlavə et"}</button>
          <p className="text-xs leading-[1.4] text-muted">İstədiyiniz qədər nöqtə əlavə edin.</p>

          {/* Parcel 2:22985 */}
          <Card>
            <h2 className="text-2xl font-bold">Bağlama</h2>
            <BoxField label="Nə göndərirsiniz?" normalCase><input className={input} value={p.what} onChange={(e) => p.setWhat(e.target.value)} placeholder="Geyim · 1 bağlama" /></BoxField>
            <div className="flex flex-wrap gap-2">
              {CONTENT_TYPES.map((c) => (
                <button key={c} type="button" aria-pressed={p.what === c} onClick={() => p.setWhat(p.what === c ? "" : c)}
                  className={clsx("rounded-xl px-3 py-2 text-[13px] font-semibold", p.what === c ? "bg-brand-surface text-link" : "bg-surface")}>{c}</button>
              ))}
            </div>
            <button type="button" role="checkbox" aria-checked={p.fragile} onClick={() => p.setFragile(!p.fragile)} className="whitespace-pre text-left text-sm font-medium">{`${p.fragile ? "☑" : "☐"}  Kövrək bağlama`}</button>
            <button type="button" role="checkbox" aria-checked={p.oversize} onClick={() => p.setOversize(!p.oversize)} className="whitespace-pre text-left text-sm font-medium">{`${p.oversize ? "☑" : "☐"}  İri ölçülü bağlama`}</button>
            <BoxField label="Çəki" normalCase><span className="whitespace-pre text-[15px] font-semibold">{`${p.weight} kq  ·  1–${num(p.maxKg, 0).replace(/\B(?=(\d{3})+(?!\d))/g, " ")} kq`}</span></BoxField>
            <div className="flex flex-wrap gap-2">
              {WEIGHT_PRESETS.filter((w) => w <= p.maxKg).map((w) => (
                <button key={w} type="button" aria-pressed={p.weight === w} onClick={() => p.setWeight(w)}
                  className={clsx("rounded-xl px-3 py-2 text-[13px] font-semibold", p.weight === w ? "bg-brand-surface text-link" : "bg-surface")}>{w} kq-dək</button>
              ))}
            </div>
            <input type="range" aria-label="Çəki" min={1} max={p.maxKg} value={p.weight} onChange={(e) => p.setWeight(+e.target.value)} className="figma-range-m" />
            <BoxField label="Bəyan edilmiş dəyər" normalCase><input className={input} inputMode="decimal" value={p.declared} onChange={(e) => p.setDeclared(e.target.value)} placeholder="100,00 ₼" /></BoxField>
            <p className="whitespace-pre text-[13px] font-medium text-link">{`✓  ${p.insured} ₼-dək dəyər daxildir`}</p>
            <p className="text-xs text-muted">{COMPENSATION_NOTE} <Link href="/terms#compensation" className="text-link">Şərtlər ↗</Link></p>
          </Card>

          {/* Extras 2:22997 */}
          <Card>
            <h2 className="text-[23px] font-bold">Əlavə xidmətlər</h2>
            {EXTRAS.map(([k, l]) => {
              const price = p.extraPrices[k];
              if (price === undefined) return null;
              const on = k === "loaders" ? p.extras.loaders > 0 : Boolean(p.extras[k]);
              return (
                <button key={k} type="button" role="checkbox" aria-checked={on} onClick={() => p.toggleExtra(k)} className="whitespace-pre text-left text-sm font-medium">
                  {`${on ? "☑" : "☐"}  ${l}${price}`}
                </button>
              );
            })}
          </Card>

          {/* Payment 2:23003 */}
          <Card>
            <h2 className="text-[23px] font-bold">Ödəniş</h2>
            <BoxField label="Ödəniş üsulu" normalCase>
              <SelectChevron>
                <select className={`${input} cursor-pointer appearance-none pr-6`} value={p.payment} onChange={(e) => p.setPayment(e.target.value as OrderMobileProps["payment"])}>
                  <option value="cash">Nağd</option><option value="card">Bank kartı</option><option value="balance">Balans</option>
                </select>
              </SelectChevron>
            </BoxField>
            <p className="text-[13px] text-muted">Bank kartı / Şirkət balansı</p>
            <BoxField label="Promokod" normalCase><input className={input} value={p.promo} onChange={(e) => p.setPromo(e.target.value)} placeholder="Kodu daxil edin" /></BoxField>
            <button type="button" onClick={p.applyPromo} className={btn("soft", "lg", "w-full")}>Promokodu tətbiq et</button>
            {p.promoNote && <p role="status" className="text-[13px] font-semibold text-muted">{p.promoNote}</p>}
          </Card>

          {/* Route preview 2:23014 */}
          <Card>
            <h2 className="text-[21px] font-bold">Marşrutunuz · {num(p.km, 1)} km</h2>
            <RouteMap route={p.route} className="h-[220px] w-full" />
            <p className="text-[13px] font-medium">{`${p.from} → ${p.to}`}</p>
          </Card>
        </div>

        {/* Price sheet 2:20297 — placed at the end of the form as in the frame; breakdown collapsible */}
        <div className="flex flex-col gap-6 rounded-3xl bg-card px-5 py-6 leading-[1.4]">
          <span className="h-[5px] w-[50px] rounded-[3px] bg-line" aria-hidden />
          <button type="button" aria-expanded={sheetOpen} onClick={() => setSheetOpen(!sheetOpen)} className="whitespace-pre text-left text-lg font-bold">
            {"Qiymət xülasəsi  "}<Chevron up={sheetOpen} className="align-middle" />
          </button>
          {sheetOpen && (
            <p className="whitespace-pre text-sm font-medium text-muted">
              {p.lines.map((l) => `${sheetLabel(l.label)}${azn(l.amount)}`).join("\n")}
            </p>
          )}
          <div className="flex items-start gap-4">
            <span className="w-[170px] text-[21px] font-semibold">Cəmi</span>
            <span className="flex-1 text-right text-[28px] font-bold">{azn(p.total)}</span>
          </div>
          {p.quoteError && <p role="alert" className="text-sm font-semibold text-brand-500">{p.quoteError}</p>}
          <button type="submit" disabled={p.placing} aria-busy={p.placing} className={btn("accent", "lg", "w-full whitespace-pre")}>{p.quoteError ? "Sifariş et  →" : `Sifariş et · ${azn(p.total)}  →`}</button>
          {p.placeError && <p role="alert" className="text-sm font-semibold text-brand-500">{p.placeError}</p>}
          <p className="text-[11px] text-muted">Təsdiqləməklə <Link href="/terms" className="text-link">xidmət şərtləri</Link> ilə razılaşırsınız.</p>
        </div>
      </form>
    </div>
  );
}
