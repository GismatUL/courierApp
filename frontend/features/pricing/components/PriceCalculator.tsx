"use client";
import { useEffect, useState, type FormEvent } from "react";
import { Bike, Car, Footprints, Truck } from "lucide-react";
import Link from "next/link";
import clsx from "clsx";
import { btn } from "@/components/ui/Button";
import { BoxField } from "@/components/ui/BoxField";
import { azn } from "@/lib/format";
import { VEHICLES, type Vehicle } from "@/features/pricing/vehicles";
import { apiPost, errorText } from "@/lib/api/client";
import type { Quote } from "@/lib/api/types";
import { useTariffs, vehicleOptions } from "@/features/pricing/quote";
import { useI18n } from "@/lib/i18n";
import { AddressInput } from "@/features/addresses/components/AddressInput";

/** Quoted when a field is left empty (the design's sample route). */
const CALC_SAMPLE = ["Nizami küçəsi 203, Bakı", "Mərkəzi Bulvar küçəsi 5, Ağ Şəhər"];

export const vehicleIcon = { foot: Footprints, moto: Bike, car: Car, truck: Truck };

/** A typed or chosen address, or the sample one when empty. */
const stop = (f: { address: string; placeId?: string }, sample: string) =>
  f.address.trim() ? { address: f.address.trim(), place_id: f.placeId } : { address: sample };

const fieldInput = "w-full bg-transparent text-[15px] font-semibold text-ink outline-none";
const heroField = "transition-colors hover:border-[#C9C1C1]";
const intro = "Ünvanları daxil edin, qiyməti öyrənin";

/** Figma "Quick price calculator" — desktop 2:20459 (576 wide, p 32, radius 24, gap 24) / mobile 2:22554 (p 20, radius 20, gap 16). */
export function PriceCalculator() {
  const { t, lang } = useI18n();
  const [from, setFrom] = useState({ address: "", placeId: undefined as string | undefined });
  const [to, setTo] = useState({ address: "", placeId: undefined as string | undefined });
  const [vehicle, setVehicle] = useState<Vehicle>("car");
  const vehicles = vehicleOptions(useTariffs());
  const offered = vehicles.some((o) => o.vehicle === vehicle);
  useEffect(() => { if (!offered) setVehicle(vehicles[0].vehicle); }, [offered, vehicles]);
  const [price, setPrice] = useState<number | null>(null);
  const [error, setError] = useState("");

  // Priced by the API (POST /quote): a 1 kg parcel, fast delivery, no extras.
  const calc = async (e: FormEvent) => {
    e.preventDefault();
    setError("");
    try {
      const q = await apiPost<Quote>("/quote", { vehicle, mode: "fast", weight: 1, stops: [stop(from, CALC_SAMPLE[0]), stop(to, CALC_SAMPLE[1])] }, lang);
      setPrice(parseFloat(q.total));
    } catch (err) {
      setPrice(null);
      setError(errorText(err, lang));
    }
  };

  return (
    <form onSubmit={calc} className="flex flex-col gap-4 rounded-[20px] bg-card p-5 lg:gap-6 lg:rounded-3xl lg:p-8 lg:shadow-[0px_12px_40px_rgba(89,26,31,0.06)]">
      <div className="flex flex-col gap-4 lg:gap-3">
        <h2 className="text-2xl font-bold leading-[1.4] text-ink lg:text-3xl lg:leading-[1.35]">Hara çatdıraq?</h2>
        <p className="hidden rounded-[10px] bg-amber-surface p-2.5 text-sm font-semibold leading-[1.4] text-muted lg:block">{intro}</p>
      </div>
      <div className="flex flex-col gap-4 lg:gap-3">
        <BoxField label={t.from} className={heroField}>
          <AddressInput className={fieldInput} value={from.address} onChange={(address, placeId) => setFrom({ address, placeId })} placeholder="Götürülmə ünvanı" required />
        </BoxField>
        <BoxField label={t.to} className={heroField}>
          <AddressInput className={fieldInput} value={to.address} onChange={(address, placeId) => setTo({ address, placeId })} placeholder="Çatdırılma ünvanı" required />
        </BoxField>
        {/* Vehicle tabs (icon + name + capacity) instead of a dropdown; native radios keep arrow-key navigation. */}
        <fieldset className="rounded-xl border border-line bg-card p-4 leading-[1.4]">
          <legend className="float-left mb-3 w-full text-xs font-semibold uppercase text-muted">{t.vehicle}</legend>
          <div className="clear-both grid grid-cols-2 gap-2 sm:grid-cols-4">
            {vehicles.map(({ vehicle: v, capacity }) => {
              const Icon = vehicleIcon[v];
              const on = vehicle === v;
              return (
                <label
                  key={v}
                  className={clsx(
                    "flex cursor-pointer flex-col items-center gap-1 rounded-[10px] border px-1.5 py-2.5 text-center transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500/40",
                    on ? "border-brand-500 bg-brand-surface" : "border-line hover:border-[#C9C1C1]",
                  )}
                >
                  <input type="radio" name="vehicle" value={v} checked={on} onChange={() => setVehicle(v)} className="sr-only" />
                  <Icon aria-hidden className={clsx("size-6", on ? "text-link" : "text-muted")} strokeWidth={1.75} />
                  <span className={clsx("whitespace-nowrap text-xs font-semibold lg:text-[13px]", on ? "text-link" : "text-ink")}>{VEHICLES[v].label}</span>
                  <span className="whitespace-nowrap text-[11px] text-muted">{capacity}</span>
                </label>
              );
            })}
          </div>
        </fieldset>
        <button className={btn("accent", "lg", "w-full")}>
          <span className="lg:hidden">{t.calc}</span><span className="hidden lg:inline">{t.calcDelivery}</span>&nbsp;&nbsp;→
        </button>
      </div>
      <div className="flex flex-col gap-4 lg:gap-3">
        <p className="text-sm font-semibold leading-[1.4] text-ink lg:text-[13px] lg:font-normal lg:leading-[1.35] lg:text-muted">
          {error ? (
            <span role="alert" className="font-semibold text-brand-500">{error}</span>
          ) : price === null ? (
            <><span className="lg:hidden">Qiymət</span><span className="hidden lg:inline">Yekun qiymət</span> marşruta görə hesablanır</>
          ) : (
            <>
              Təxmini qiymət: <b className="text-ink">{azn(price)}</b> ·{" "}
              <Link href="/order" className="font-semibold text-link">Sifariş et →</Link>
            </>
          )}
        </p>
        <Link href="/business" className="hidden text-sm font-semibold leading-[1.4] text-link lg:block">{t.forBusiness}&nbsp;&nbsp;↗</Link>
      </div>
      <p className="rounded-[20px] bg-amber-surface p-[14px] text-sm font-semibold leading-[1.4] text-muted lg:hidden">{intro}</p>
    </form>
  );
}
