import { LinkButton } from "@/components/ui/Button";
import { Band, Eyebrow } from "@/components/ui/Section";
import { Desk } from "@/components/ui/Responsive";
import { CourierPhoto } from "@/features/home/components/HeroBlock";

/** Courier recruitment 2:20225 / 2:20288 */
export function CourierRecruitmentSection() {
  return (
    <Band tone="subtle" className="lg:py-16">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-14">
        <div className="flex flex-col items-start gap-6 leading-[1.4] lg:w-[650px] lg:min-w-0 lg:shrink lg:gap-4">
          <Desk><Eyebrow>ŞƏHƏRİ TANIYIRSAN? QAZANMAĞA BAŞLA.</Eyebrow></Desk>
          <h2 className="text-[34px] font-bold text-ink lg:text-[44px]">Sənin vaxtın.<br />Sənin qazancın.</h2>
          <CourierPhoto className="h-[218.75px] w-full max-w-[350px] lg:hidden" />
          <p className="text-base text-muted lg:text-lg">10 dəqiqəyə onlayn qeydiyyat. Sərbəst qrafik. Gündəlik qazanc.</p>
          <LinkButton href="/courier" variant="accent" size="lg" className="w-full lg:max-w-[300px]">Qazanmağa başla&nbsp;&nbsp;↗</LinkButton>
        </div>
        <div className="hidden lg:block lg:h-[330px] lg:w-[606px] lg:min-w-0 lg:shrink">
          <CourierPhoto className="h-[284.375px] w-full max-w-[455px] lg:ml-[65px]" />
        </div>
      </div>
    </Band>
  );
}
