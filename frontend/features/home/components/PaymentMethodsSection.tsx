import { Band } from "@/components/ui/Section";
import type { Copy } from "@/lib/texts";

const PAYMENTS = ["₼  Nağd ödəniş", "▰  Bank kartı", "↔  Şirkətlər üçün köçürmə"];

/** Payment methods 2:20226 / 2:20289 */
export function PaymentMethodsSection({ t }: { t: Copy }) {
  const payments = t.list("home_payments", PAYMENTS);
  const note = t.s("home_payments_note", "Hüquqi şəxslər üçün müqavilə və hesab-faktura təqdim olunur.");
  const noteMobile = t.s("home_payments_note_m", "Şirkətlər üçün müqavilə və hesab-faktura.");
  return (
    <Band className="leading-[1.4] lg:py-12">
      <h2 className="text-[28px] font-bold text-ink lg:text-[32px]">
        <span className="lg:hidden">{t.s("home_payments_title_m", "Rahat üsulla ödəyin.")}</span>
        <span className="hidden lg:inline">{t.s("home_payments_title", "Sizə rahat olan üsulla ödəyin.")}</span>
      </h2>
      <div className="grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-5">
        {payments.map((p) => (
          <div key={p} className="whitespace-pre rounded-[20px] bg-surface p-5 text-[17px] font-semibold text-ink lg:rounded-3xl lg:p-6 lg:text-[19px]">{p}</div>
        ))}
      </div>
      {(note || noteMobile) && <p className="text-sm text-muted"><span className="lg:hidden">{noteMobile}</span><span className="hidden lg:inline">{note}</span></p>}
    </Band>
  );
}
