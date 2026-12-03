import { StoreBadges } from "@/components/ui/Illustrations";
import { external, loadSite } from "@/lib/site";
import { Band } from "@/components/ui/Section";
import { Desk, Mob } from "@/components/ui/Responsive";
import { PhoneTracking, PhoneTrackingMobile } from "@/features/home/components/PhoneTracking";

/** Mobile app 2:20223 / 2:20286 */
export async function MobileAppSection() {
  const { links } = await loadSite();
  return (
    <Band tone="blue" className="lg:py-16">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-[72px]">
        <div className="flex flex-col gap-6 leading-[1.4] text-white lg:w-[700px] lg:min-w-0 lg:shrink lg:gap-4">
          <Desk><p className="text-xs font-bold text-[#FCEBEC]">BÜTÜN ÇATDIRILMALAR CİBİNİZDƏ</p></Desk>
          <h2 className="text-[34px] font-bold lg:text-[48px]">Bir tətbiq.<br />Min bir rahatlıq.</h2>
          <p className="text-base lg:text-lg">
            <span className="lg:hidden">Sifariş verin, izləyin, təkrar göndərin.</span>
            <span className="hidden lg:inline">Sifariş verin, kuryeri izləyin, təkrar göndərin.<br />Hər şey bir toxunuş uzaqlığında.</span>
          </p>
          <PhoneTrackingMobile className="lg:hidden" />
          <Desk><StoreBadges links={links} /></Desk>
          <p className="whitespace-pre text-[13px] font-medium lg:text-sm">
            <span className="lg:hidden">{"★ 4,9 / 5 · Nümunə reytinq"}</span>
            <span className="hidden lg:inline">{"★ 4,9 / 5  ·  Nümunə tətbiq reytinqi"}</span>
          </p>
          <Mob><StoreBadges links={links} className="flex-col gap-6 [&>a]:w-full" /></Mob>
          <Desk><a href={links.appStore} {...external(links.appStore)} className="text-sm font-semibold">QR ilə yüklə&nbsp;&nbsp;↗</a></Desk>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src="/figma/phone/qr.svg" alt="Tətbiqi yükləmək üçün QR kod" width={132} height={132} />
          <p className="text-[11px]">Nümunə QR · tətbiq linki ilə əvəz edin</p>
        </div>
        <div className="hidden justify-center gap-5 lg:flex lg:w-[540px] lg:min-w-0 lg:shrink">
          <PhoneTracking width={260} />
          <PhoneTracking width={260} />
        </div>
      </div>
    </Band>
  );
}
