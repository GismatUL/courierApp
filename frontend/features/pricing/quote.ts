"use client";
import { useEffect, useRef, useState } from "react";
import { apiGet, apiPost, errorText } from "@/lib/api/client";
import type { Quote, QuoteInput, Tariffs } from "@/lib/api/types";
import { num } from "@/lib/format";
import { VEHICLES, type Vehicle } from "@/features/pricing/vehicles";
import type { Lang } from "@/lib/i18n";

/**
 * Live price from POST /api/v1/quote, re-requested 300 ms after the input stops changing.
 * Keeps showing the last price while a new one loads; answers to outdated inputs are dropped.
 * `input` null = nothing to price yet.
 */
export function useQuote(input: QuoteInput | null, lang: Lang) {
  const [quote, setQuote] = useState<Quote | null>(null);
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);
  const latest = useRef(0);
  const key = input ? JSON.stringify(input) : "";

  useEffect(() => {
    if (!key) return;
    const id = ++latest.current;
    setLoading(true);
    const timer = setTimeout(() => {
      apiPost<Quote>("/quote", JSON.parse(key), lang)
        .then((q) => { if (id === latest.current) { setQuote(q); setError(""); } })
        .catch((e) => { if (id === latest.current) setError(errorText(e, lang)); })
        .finally(() => { if (id === latest.current) setLoading(false); });
    }, 300);
    return () => clearTimeout(timer);
  }, [key, lang]);

  return { quote, error, loading };
}

/** "14.20" → 14.2 for the azn()/num() formatters. */
export const amount = (v: string | undefined) => (v ? parseFloat(v) : 0);

let tariffsLoad: Promise<Tariffs | null> | null = null;

/** GET /api/v1/tariffs once per page load: the admin's extras, weight limits and insurance rule. Null until loaded or if the API is down. */
export function useTariffs(): Tariffs | null {
  const [tariffs, setTariffs] = useState<Tariffs | null>(null);
  useEffect(() => {
    tariffsLoad ??= apiGet<Tariffs>("/tariffs").catch(() => {
      tariffsLoad = null;
      return null;
    });
    let live = true;
    tariffsLoad.then((t) => live && setTariffs(t));
    return () => { live = false; };
  }, []);
  return tariffs;
}

const EXTRA_CODES = { doorToDoor: "door_to_door", loaders: "loader", thermalBag: "thermal_bag", sms: "sms" } as const;
export type ExtraKey = keyof typeof EXTRA_CODES;

/** An extra's price tag from the admin price list ("+1,00 ₼", "Pulsuz"); the design copy until it loads; null = switched off in the admin. */
export function extraTag(tariffs: Tariffs | null, key: ExtraKey, fallback: string): string | null {
  if (!tariffs) return fallback;
  const extra = tariffs.extras.find((e) => e.code === EXTRA_CODES[key]);
  if (!extra) return null;
  const price = parseFloat(extra.price);
  return price ? `+${num(price)} ₼${key === "loaders" ? "-dən" : ""}` : "Pulsuz";
}

/** A vehicle's weight limit from the admin tariff, else the bundled one. */
export const maxKgOf = (tariffs: Tariffs | null, vehicle: Vehicle) =>
  parseFloat(tariffs?.vehicles.find((v) => v.vehicle === vehicle)?.max_kg ?? "") || VEHICLES[vehicle].maxKg;

/** Declared value included in the price ("100"), from the insurance rule; the design's 100 ₼ until it loads. */
export function insuredUpTo(tariffs: Tariffs | null): string {
  const value = tariffs ? parseFloat(tariffs.rules.insurance_included_value) : 100;
  return num(value, Number.isInteger(value) ? 0 : 2);
}

const kg = (n: number) => (Number.isInteger(n) ? num(n, 0).replace(/\B(?=(\d{3})+(?!\d))/g, " ") : num(n));

/**
 * Vehicles to offer, with capacity copy from the admin's weight limit ("200 kq-dək"): the active tariffs in the
 * admin's order. The bundled list until loaded, if the API is down or if every tariff is switched off.
 */
export function vehicleOptions(tariffs: Tariffs | null): { vehicle: Vehicle; capacity: string }[] {
  const active = (tariffs?.vehicles ?? []).filter((v) => v.vehicle in VEHICLES);
  if (!active.length) return (Object.keys(VEHICLES) as Vehicle[]).map((vehicle) => ({ vehicle, capacity: VEHICLES[vehicle].capacity }));
  return active.map((v) => ({ vehicle: v.vehicle, capacity: `${kg(maxKgOf(tariffs, v.vehicle))} kq-dək` }));
}
