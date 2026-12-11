import { StoreBadges } from "@/components/ui/Illustrations";
import { Lines } from "@/components/ui/Lines";
import { external, loadSite } from "@/lib/site";
import type { Copy } from "@/lib/texts";
import { Band } from "@/components/ui/Section";
import { Desk, Mob } from "@/components/ui/Responsive";
import { PhoneTracking, PhoneTrackingMobile } from "@/features/home/components/PhoneTracking";

/** Mobile app 2:20223 / 2:20286 */
export async function MobileAppSection({ t }: { t: Copy }) {
  const { links } = await loadSite();
  const eyebrow = t.s("home_app_eyebrow", "BÜTÜN ÇATDIRILMALAR CİBİNİZDƏ");
  const rating = t.s("home_app_rating", "★ 4,9 / 5  ·  Nümunə tətbiq reytinqi");
  const ratingMobile = t.s("home_app_rating_m", "★ 4,9 / 5 · Nümunə reytinq");
  const qrNote = t.s("home_app_qr_note", "Nümunə QR · tətbiq linki ilə əvəz edin");
  return (
    <Band tone="blue" className="lg:py-16">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-[72px]">
        <div className="flex flex-col gap-6 leading-[1.4] text-white lg:w-[700px] lg:min-w-0 lg:shrink lg:gap-4">
          {eyebrow && <Desk><p className="text-xs font-bold text-[#FCEBEC]">{eyebrow}</p></Desk>}
          <h2 className="text-[34px] font-bold lg:text-[48px]"><Lines text={t.s("home_app_title", "Bir tətbiq.\nMin bir rahatlıq.")} /></h2>
          <p className="text-base lg:text-lg">
            <span className="lg:hidden">{t.s("home_app_text_m", "Sifariş verin, izləyin, təkrar göndərin.")}</span>
            <span className="hidden lg:inline"><Lines text={t.s("home_app_text", "Sifariş verin, kuryeri izləyin, təkrar göndərin.\nHər şey bir toxunuş uzaqlığında.")} /></span>
          </p>
          <PhoneTrackingMobile className="lg:hidden" />
          <Desk><StoreBadges links={links} /></Desk>
          {(rating || ratingMobile) && (
            <p className="whitespace-pre text-[13px] font-medium lg:text-sm">
              <span className="lg:hidden">{ratingMobile}</span>
              <span className="hidden lg:inline">{rating}</span>
            </p>
          )}
          <Mob><StoreBadges links={links} className="flex-col gap-6 [&>a]:w-full" /></Mob>
          <Desk><a href={links.appStore} {...external(links.appStore)} className="text-sm font-semibold">QR ilə yüklə&nbsp;&nbsp;↗</a></Desk>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src="/figma/phone/qr.svg" alt="Tətbiqi yükləmək üçün QR kod" width={132} height={132} />
          {qrNote && <p className="text-[11px]">{qrNote}</p>}
        </div>
        <div className="hidden justify-center gap-5 lg:flex lg:w-[540px] lg:min-w-0 lg:shrink">
          <PhoneTracking width={260} />
          <PhoneTracking width={260} />
        </div>
      </div>
    </Band>
  );
}
