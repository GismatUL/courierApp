import clsx from "clsx";
import { BoxField } from "@/components/ui/BoxField";
import { PhoneInput } from "@/components/ui/PhoneInput";
import type { Point } from "@/features/orders/orderDraft";
import { input, SAMPLE } from "@/features/orders/orderForm";
import { AddressInput } from "@/features/addresses/components/AddressInput";

export function PointCard({ index, point, onChange, onRemove }: { index: number; point: Point; onChange: (p: Partial<Point>) => void; onRemove?: () => void }) {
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
      <BoxField label="Ünvan (küçə və ev nömrəsi)" normalCase className="[&>span]:whitespace-pre">
        <AddressInput className={input} value={point.address} onChange={(address, placeId) => onChange({ address, placeId })} placeholder={s.address} />
      </BoxField>
      <div className="grid gap-x-4 gap-y-5 sm:grid-cols-2">
        <BoxField label="Gün və vaxt aralığı" normalCase><input className={input} value={point.window} onChange={(e) => onChange({ window: e.target.value })} placeholder={s.window} /></BoxField>
        <BoxField label="Əlaqədar şəxs" normalCase><input className={input} value={point.name} onChange={(e) => onChange({ name: e.target.value })} placeholder={s.name} /></BoxField>
        <BoxField label="Telefon nömrəsi" normalCase><PhoneInput className={input} autoComplete="off" value={point.phone} onChange={(phone) => onChange({ phone })} placeholder={s.phone} /></BoxField>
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
