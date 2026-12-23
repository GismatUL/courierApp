"use client";
import { useEffect, useRef, useState, type FocusEvent } from "react";
import { Bike, Car, Footprints, Truck } from "lucide-react";
import Link from "next/link";
import clsx from "clsx";
import { btn } from "@/components/ui/Button";
import { BoxField } from "@/components/ui/BoxField";
import { azn } from "@/lib/format";
import { VEHICLES, type Vehicle } from "@/features/pricing/vehicles";
import { amount, useQuote, useTariffs, vehicleOptions } from "@/features/pricing/quote";
import { useI18n } from "@/lib/i18n";
import { AddressInput } from "@/features/addresses/components/AddressInput";
import { clearDraft, draftFromCalculator, saveDraft } from "@/features/orders/orderDraft";

export const vehicleIcon = { foot: Footprints, moto: Bike, car: Car, truck: Truck };

type Stop = { address: string; placeId?: string };

/** Ready to price: chosen from the list or the map, or typed by hand and no longer being edited. */
const isSet = (stop: Stop, editing: boolean) => Boolean(stop.placeId) || (!editing && stop.address.trim().length >= 3);
const toStop = (stop: Stop) => ({ address: stop.address.trim(), place_id: stop.placeId });

const fieldInput = "w-full bg-transparent text-[15px] font-semibold text-ink outline-none";
const heroField = "transition-colors hover:border-[#C9C1C1]";
const intro = "Ünvanları daxil edin, qiyməti öyrənin";

/** Figma "Quick price calculator" — desktop 2:20459 (576 wide, p 32, radius 24, gap 24) / mobile 2:22554 (p 20, radius 20, gap 16). */
export function PriceCalculator() {
  const { t, lang } = useI18n();
  const [from, setFrom] = useState<Stop>({ address: "" });
  const [to, setTo] = useState<Stop>({ address: "" });
  const [vehicle, setVehicle] = useState<Vehicle>("car");
  const vehicles = vehicleOptions(useTariffs());
  const offered = vehicles.some((o) => o.vehicle === vehicle);
  useEffect(() => { if (!offered) setVehicle(vehicles[0].vehicle); }, [offered, vehicles]);
  // The address field being typed in: half-typed text is not priced.
  const [editing, setEditing] = useState<"from" | "to" | null>(null);
  const track = (field: "from" | "to") => ({
    onFocus: (e: FocusEvent) => { if (e.target instanceof HTMLInputElement) setEditing(field); },
    onBlur: () => setEditing(null),
  });

  // Priced by the API (POST /quote) as soon as both addresses are set, and again on every change: a 1 kg parcel, fast delivery, no extras.
  const ready = isSet(from, editing === "from") && isSet(to, editing === "to");
  const { quote, error, loading } = useQuote(ready ? { vehicle, mode: "fast", weight: 1, stops: [toStop(from), toStop(to)] } : null, lang);
  const failed = ready && !loading && Boolean(error);

  // Every "Sifariş et" link on the page opens /order with what is filled in here. Untouched fields leave a waiting draft alone.
  const drafted = useRef(false);
  useEffect(() => {
    if (from.address.trim() || to.address.trim()) {
      saveDraft(draftFromCalculator(vehicle, [from, to]));
      drafted.current = true;
    } else if (drafted.current) {
      clearDraft();
      drafted.current = false;
    }
  }, [from, to, vehicle]);

  return (
    <form onSubmit={(e) => e.preventDefault()} className="flex flex-col gap-4 rounded-[20px] bg-card p-5 lg:gap-6 lg:rounded-3xl lg:p-8 lg:shadow-[0px_12px_40px_rgba(89,26,31,0.06)]">
      <div className="flex flex-col gap-4 lg:gap-3">
        <h2 className="text-2xl font-bold leading-[1.4] text-ink lg:text-3xl lg:leading-[1.35]">Hara çatdıraq?</h2>
        <p className="hidden rounded-[10px] bg-amber-surface p-2.5 text-sm font-semibold leading-[1.4] text-muted lg:block">{intro}</p>
      </div>
      <div className="flex flex-col gap-4 lg:gap-3">
        <div {...track("from")}>
          <BoxField label={t.from} className={heroField}>
            <AddressInput className={fieldInput} value={from.address} onChange={(address, placeId) => setFrom({ address, placeId })} placeholder="Götürülmə ünvanı" required />
          </BoxField>
        </div>
        <div {...track("to")}>
          <BoxField label={t.to} className={heroField}>
            <AddressInput className={fieldInput} value={to.address} onChange={(address, placeId) => setTo({ address, placeId })} placeholder="Çatdırılma ünvanı" required />
          </BoxField>
        </div>
        {/* Vehicle tabs (icon + name + capacity) instead of a dropdown; native radios keep arrow-key navigation. */}
        <fieldset className="rounded-xl border border-line bg-card p-4 leading-[1.4]">
          <legend className="float-left mb-3 w-full text-sm font-semibold uppercase text-muted">{t.vehicle}</legend>
          <div className="clear-both grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            {vehicles.map(({ vehicle: v, capacity }) => {
              const Icon = vehicleIcon[v];
              const on = vehicle === v;
              return (
                <label
                  key={v}
                  className={clsx(
                    "flex min-h-[104px] cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl border-2 px-2 py-3.5 text-center transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500/40",
                    on ? "border-brand-500 bg-brand-surface" : "border-line hover:border-[#C9C1C1]",
                  )}
                >
                  <input type="radio" name="vehicle" value={v} checked={on} onChange={() => setVehicle(v)} className="sr-only" />
                  <Icon aria-hidden className={clsx("size-8", on ? "text-link" : "text-muted")} strokeWidth={1.75} />
                  <span className={clsx("whitespace-nowrap text-sm font-bold lg:text-[15px]", on ? "text-link" : "text-ink")}>{VEHICLES[v].label}</span>
                  <span className="whitespace-nowrap text-xs text-muted">{capacity}</span>
                </label>
              );
            })}
          </div>
        </fieldset>
      </div>
      <div className="flex flex-col gap-4 lg:gap-3">
        {/* Result in its own bordered box so the price reads at a glance. */}
        <div
          aria-live="polite"
          aria-busy={ready && loading}
          className={clsx(
            "rounded-2xl border-2 px-5 py-4",
            failed ? "border-brand-500/40 bg-brand-surface" : !ready || !quote ? "border-dashed border-line" : "border-brand-500 bg-brand-surface",
          )}
        >
          {failed ? (
            <p role="alert" className="text-[15px] font-semibold leading-[1.4] text-brand-500">{error}</p>
          ) : !ready ? (
            <p className="text-[15px] font-semibold leading-[1.4] text-muted">
              <span className="lg:hidden">Qiymət</span><span className="hidden lg:inline">Yekun qiymət</span> marşruta görə hesablanır
            </p>
          ) : !quote ? (
            <p className="text-[15px] font-semibold leading-[1.4] text-muted">Qiymət hesablanır…</p>
          ) : (
            <div className={clsx("flex flex-wrap items-center justify-between gap-3 transition-opacity", loading && "opacity-50")}>
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-muted">Təxmini qiymət</p>
                <p className="text-[32px] font-bold leading-tight text-ink lg:text-[40px]">{azn(amount(quote.total))}</p>
              </div>
              <Link href="/order" className={btn("accent", "md")}>Sifariş et →</Link>
            </div>
          )}
        </div>
        <Link href="/business" className="hidden text-sm font-semibold leading-[1.4] text-link lg:block">{t.forBusiness}&nbsp;&nbsp;↗</Link>
      </div>
      <p className="rounded-[20px] bg-amber-surface p-[14px] text-sm font-semibold leading-[1.4] text-muted lg:hidden">{intro}</p>
    </form>
  );
}
