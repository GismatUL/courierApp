import { LinkButton } from "@/components/ui/Button";
import { Lines } from "@/components/ui/Lines";
import { Band, Eyebrow } from "@/components/ui/Section";
import { Desk } from "@/components/ui/Responsive";
import type { Copy } from "@/lib/texts";
import { CourierPhoto } from "@/features/home/components/HeroBlock";

/** Courier recruitment 2:20225 / 2:20288 */
export function CourierRecruitmentSection({ t }: { t: Copy }) {
  const eyebrow = t.s("home_courier_eyebrow", "ŞƏHƏRİ TANIYIRSAN? QAZANMAĞA BAŞLA.");
  const button = t.s("home_courier_button", "Qazanmağa başla");
  return (
    <Band tone="subtle" className="lg:py-16">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-14">
        <div className="flex flex-col items-start gap-6 leading-[1.4] lg:w-[650px] lg:min-w-0 lg:shrink lg:gap-4">
          {eyebrow && <Desk><Eyebrow>{eyebrow}</Eyebrow></Desk>}
          <h2 className="text-[34px] font-bold text-ink lg:text-[44px]"><Lines text={t.s("home_courier_title", "Sənin vaxtın.\nSənin qazancın.")} /></h2>
          <CourierPhoto className="h-[218.75px] w-full max-w-[350px] lg:hidden" />
          <p className="text-base text-muted lg:text-lg">{t.s("home_courier_text", "10 dəqiqəyə onlayn qeydiyyat. Sərbəst qrafik. Gündəlik qazanc.")}</p>
          {button && <LinkButton href="/courier" variant="accent" size="lg" className="w-full lg:max-w-[300px]">{button}&nbsp;&nbsp;↗</LinkButton>}
        </div>
        <div className="hidden lg:block lg:h-[330px] lg:w-[606px] lg:min-w-0 lg:shrink">
          <CourierPhoto className="h-[284.375px] w-full max-w-[455px] lg:ml-[65px]" />
        </div>
      </div>
    </Band>
  );
}
