import { LinkButton } from "@/components/ui/Button";
import { Lines } from "@/components/ui/Lines";
import { Band, Eyebrow } from "@/components/ui/Section";
import { Desk } from "@/components/ui/Responsive";
import type { Copy } from "@/lib/texts";

/** Cash collection 2:20222 / 2:20285 */
export function CashCollectionSection({ t }: { t: Copy }) {
  const eyebrow = t.s("home_cash_eyebrow", "MƏHSULUN ÖDƏNİŞİNİ DƏ BİZƏ ETİBAR EDİN");
  const order = t.s("home_cash_order", "SİFARİŞ #AZ-2050");
  const rows = t.rows("home_cash_rows", [["Məhsulun dəyəri", "45,00 ₼"], ["Çatdırılma", "8,40 ₼"]], 2);
  const [totalLabel, total] = t.rows("home_cash_total", [["Alıcıdan alınacaq", "53,40 ₼"]], 2)[0] ?? ["", ""];
  const note = t.s("home_cash_note", "✓ Məbləğ hesabınıza köçürülür");
  return (
    <Band className="leading-[1.4] lg:py-16">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-14">
        <div className="flex flex-col items-start gap-6 lg:w-[650px] lg:min-w-0 lg:shrink lg:gap-4">
          {eyebrow && <Desk><Eyebrow>{eyebrow}</Eyebrow></Desk>}
          <h2 className="text-[30px] font-bold text-ink lg:text-[38px]"><Lines breaks="mobile" text={t.s("home_cash_title", "Çatdıraq.\nÖdənişi də alaq.")} /></h2>
          <p className="text-base text-muted lg:text-[17px]">
            <span className="lg:hidden">{t.s("home_cash_text_m", "Kuryer məhsulun pulunu ödəsin və ya alıcıdan nağd ödənişi toplasın. Məbləği sifarişdə qeyd edin.")}</span>
            <span className="hidden lg:inline">{t.s("home_cash_text", "Kuryer malın pulunu əvvəlcədən ödəyə və ya alıcıdan nağd ödənişi toplaya bilər. Məbləği sifarişdə qeyd edin.")}</span>
          </p>
          <Desk><LinkButton href="/business" variant="soft" size="lg" className="w-full max-w-[260px]">Ətraflı məlumat&nbsp;&nbsp;↗</LinkButton></Desk>
        </div>
        <div className="flex flex-col gap-4 rounded-[20px] bg-amber-surface p-5 text-ink lg:w-[606px] lg:min-w-0 lg:shrink lg:rounded-3xl lg:p-8">
          {order && <Desk><p className="text-xs font-semibold">{order}</p></Desk>}
          <dl className="flex flex-col text-lg font-medium lg:text-[22px]">
            {rows.map(([label, amount]) => (
              <div key={label} className="flex justify-between gap-6"><dt>{label}</dt><dd className="tabular-nums">{amount}</dd></div>
            ))}
          </dl>
          {totalLabel && <p className="flex justify-between gap-6 text-2xl font-bold"><span>{totalLabel}</span><span className="tabular-nums">{total}</span></p>}
          {note && <Desk><p className="text-sm font-medium">{note}</p></Desk>}
        </div>
      </div>
    </Band>
  );
}
