import { LinkButton } from "@/components/ui/Button";
import { Band, Eyebrow } from "@/components/ui/Section";
import { Desk } from "@/components/ui/Responsive";

/** Cash collection 2:20222 / 2:20285 */
export function CashCollectionSection() {
  return (
    <Band className="leading-[1.4] lg:py-16">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-14">
        <div className="flex flex-col items-start gap-6 lg:w-[650px] lg:min-w-0 lg:shrink lg:gap-4">
          <Desk><Eyebrow>MƏHSULUN ÖDƏNİŞİNİ DƏ BİZƏ ETİBAR EDİN</Eyebrow></Desk>
          <h2 className="text-[30px] font-bold text-ink lg:text-[38px]">Çatdıraq.<br className="lg:hidden" /> Ödənişi də alaq.</h2>
          <p className="text-base text-muted lg:text-[17px]">
            <span className="lg:hidden">Kuryer məhsulun pulunu ödəsin və ya alıcıdan nağd ödənişi toplasın. Məbləği sifarişdə qeyd edin.</span>
            <span className="hidden lg:inline">Kuryer malın pulunu əvvəlcədən ödəyə və ya alıcıdan nağd ödənişi toplaya bilər. Məbləği sifarişdə qeyd edin.</span>
          </p>
          <Desk><LinkButton href="/business" variant="soft" size="lg" className="w-full max-w-[260px]">Ətraflı məlumat&nbsp;&nbsp;↗</LinkButton></Desk>
        </div>
        <div className="flex flex-col gap-4 whitespace-pre rounded-[20px] bg-amber-surface p-5 text-ink lg:w-[606px] lg:min-w-0 lg:shrink lg:rounded-3xl lg:p-8">
          <Desk><p className="text-xs font-semibold">SİFARİŞ #AZ-2050</p></Desk>
          <p className="text-lg font-medium lg:text-[22px]">
            <span className="lg:hidden">{"Məhsul      45,00 ₼\nÇatdırılma    8,40 ₼"}</span>
            <span className="hidden lg:inline">{"Məhsulun dəyəri             45,00 ₼\nÇatdırılma                       8,40 ₼"}</span>
          </p>
          <p className="text-2xl font-bold"><span className="lg:hidden">{"Alıcıdan      53,40 ₼"}</span><span className="hidden lg:inline">{"Alıcıdan alınacaq          53,40 ₼"}</span></p>
          <Desk><p className="text-sm font-medium">✓ Məbləğ hesabınıza köçürülür</p></Desk>
        </div>
      </div>
    </Band>
  );
}
