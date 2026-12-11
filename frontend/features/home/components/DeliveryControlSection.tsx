import { LinkButton } from "@/components/ui/Button";
import { Lines } from "@/components/ui/Lines";
import { Band, Eyebrow } from "@/components/ui/Section";
import { Desk, Mob } from "@/components/ui/Responsive";
import type { Copy } from "@/lib/texts";
import { PhoneTracking, PhoneTrackingMobile } from "@/features/home/components/PhoneTracking";

const POINTS = ["Kuryerinizin canlı mövqeyi", "Hər mərhələdə status bildirişi", "Sifarişi yolda redaktə edin"];

/** Delivery control 2:20220 / 2:20283 */
export function DeliveryControlSection({ t }: { t: Copy }) {
  const eyebrow = t.s("home_control_eyebrow", "NƏZARƏT HƏMİŞƏ SİZDƏDİR");
  const button = t.s("home_control_button", "Çatdırılmaya başla");
  return (
    <Band className="lg:py-[72px]">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-[72px]">
        <div className="flex flex-col items-start gap-6 leading-[1.4] lg:w-[650px] lg:min-w-0 lg:shrink lg:gap-4">
          {eyebrow && <Desk><Eyebrow>{eyebrow}</Eyebrow></Desk>}
          <h2 className="text-[30px] font-bold text-ink lg:text-[42px]"><Lines text={t.s("home_control_title", "Bağlamanız hardadır?\nBir baxışda bilin.")} /></h2>
          <Mob><p className="text-base text-muted">{t.s("home_control_text_m", "Canlı xəritə, statuslar və yolda redaktə. Nəzarət həmişə sizdədir.")}</p></Mob>
          <Desk>
            <p className="text-lg text-muted">{t.s("home_control_text", "Kuryeri xəritədə canlı izləyin. Statuslardan xəbərdar olun, ünvan və qeydləri yolda dəyişin.")}</p>
            {t.list("home_control_points", POINTS).map((x, i) => (
              <p key={x} className="whitespace-pre text-[17px] font-semibold text-ink">{`${String(i + 1).padStart(2, "0")}   ${x}`}</p>
            ))}
            {button && <LinkButton href="/order" variant="accent" size="lg" className="w-full max-w-[290px]">{button}&nbsp;&nbsp;↗</LinkButton>}
          </Desk>
        </div>
        <PhoneTrackingMobile className="lg:hidden" />
        <div className="hidden justify-center rounded-3xl bg-brand-surface p-8 lg:flex lg:w-[590px] lg:min-w-0 lg:shrink">
          <PhoneTracking />
        </div>
      </div>
    </Band>
  );
}
