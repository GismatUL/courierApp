import { Band } from "@/components/ui/Section";

const PAYMENTS = ["₼  Nağd ödəniş", "▰  Bank kartı", "↔  Şirkətlər üçün köçürmə"];

/** Payment methods 2:20226 / 2:20289 */
export function PaymentMethodsSection() {
  return (
    <Band className="leading-[1.4] lg:py-12">
      <h2 className="text-[28px] font-bold text-ink lg:text-[32px]"><span className="lg:hidden">Rahat üsulla ödəyin.</span><span className="hidden lg:inline">Sizə rahat olan üsulla ödəyin.</span></h2>
      <div className="grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-5">
        {PAYMENTS.map((p) => (
          <div key={p} className="whitespace-pre rounded-[20px] bg-surface p-5 text-[17px] font-semibold text-ink lg:rounded-3xl lg:p-6 lg:text-[19px]">{p}</div>
        ))}
      </div>
      <p className="text-sm text-muted"><span className="lg:hidden">Şirkətlər üçün müqavilə və hesab-faktura.</span><span className="hidden lg:inline">Hüquqi şəxslər üçün müqavilə və hesab-faktura təqdim olunur.</span></p>
    </Band>
  );
}
