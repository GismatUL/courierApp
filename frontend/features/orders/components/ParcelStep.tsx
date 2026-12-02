import Link from "next/link";
import clsx from "clsx";
import { BoxField } from "@/components/ui/BoxField";
import { input } from "@/features/orders/orderForm";
import { COMPENSATION_NOTE, CONTENT_TYPES, WEIGHT_PRESETS } from "@/features/orders/orderOptions";
import { StepCard } from "@/features/orders/components/StepCard";

const chip = (on: boolean) => clsx("rounded-xl px-3 py-2 text-[13px] font-semibold", on ? "bg-brand-surface text-link" : "bg-surface text-ink");

/** Order step 03 · parcel and insurance (Figma 2:21354): contents, declared value, flags, weight. */
export function ParcelStep({ what, setWhat, declared, setDeclared, fragile, setFragile, oversize, setOversize, weight, setWeight, maxKg, insured }: {
  what: string; setWhat: (s: string) => void; declared: string; setDeclared: (s: string) => void;
  fragile: boolean; setFragile: (b: boolean) => void; oversize: boolean; setOversize: (b: boolean) => void;
  weight: number; setWeight: (n: number) => void; maxKg: number; insured: string;
}) {
  return (
    <StepCard title="03  Nə göndərirsiniz?">
      <div className="grid gap-4 sm:grid-cols-[480fr_296fr]">
        <BoxField label="Bağlamanın tərkibi" normalCase><input className={input} value={what} onChange={(e) => setWhat(e.target.value)} placeholder="Geyim · 1 bağlama" /></BoxField>
        <BoxField label="Bəyan edilmiş dəyər" normalCase><input className={input} inputMode="decimal" value={declared} onChange={(e) => setDeclared(e.target.value)} placeholder="100,00 ₼" /></BoxField>
      </div>
      <div className="flex flex-wrap gap-2" aria-label="Nə göndərirsiniz?">
        {CONTENT_TYPES.map((c) => (
          <button key={c} type="button" aria-pressed={what === c} onClick={() => setWhat(what === c ? "" : c)} className={chip(what === c)}>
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
          <button key={w} type="button" aria-pressed={weight === w} onClick={() => setWeight(w)} className={chip(weight === w)}>
            {w} kq-dək
          </button>
        ))}
      </div>
      <p className="whitespace-pre text-xs text-muted">{`1 kq                                                                                           ${maxKg} kq`}</p>
      <Link href="/terms#compensation" className="whitespace-pre text-[13px] font-medium text-link">{`✓  ${insured} ₼-dək bəyan edilmiş dəyər daxildir. Sığorta şərtləri  ↗`}</Link>
      <p className="text-[13px] text-muted">{COMPENSATION_NOTE}</p>
    </StepCard>
  );
}
