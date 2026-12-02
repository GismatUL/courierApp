import { LinkButton } from "@/components/ui/Button";
import { Band, Eyebrow } from "@/components/ui/Section";
import { Desk, Mob } from "@/components/ui/Responsive";
import { PhoneTracking, PhoneTrackingMobile } from "@/features/home/components/PhoneTracking";

/** Delivery control 2:20220 / 2:20283 */
export function DeliveryControlSection() {
  return (
    <Band className="lg:py-[72px]">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-[72px]">
        <div className="flex flex-col items-start gap-6 leading-[1.4] lg:w-[650px] lg:min-w-0 lg:shrink lg:gap-4">
          <Desk><Eyebrow>NƏZARƏT HƏMİŞƏ SİZDƏDİR</Eyebrow></Desk>
          <h2 className="text-[30px] font-bold text-ink lg:text-[42px]">Bağlamanız hardadır?<br />Bir baxışda bilin.</h2>
          <Mob><p className="text-base text-muted">Canlı xəritə, statuslar və yolda redaktə. Nəzarət həmişə sizdədir.</p></Mob>
          <Desk>
            <p className="text-lg text-muted">Kuryeri xəritədə canlı izləyin. Statuslardan xəbərdar olun, ünvan və qeydləri yolda dəyişin.</p>
            {["01   Kuryerinizin canlı mövqeyi", "02   Hər mərhələdə status bildirişi", "03   Sifarişi yolda redaktə edin"].map((x) => (
              <p key={x} className="whitespace-pre text-[17px] font-semibold text-ink">{x}</p>
            ))}
            <LinkButton href="/order" variant="accent" size="lg" className="w-full max-w-[290px]">Çatdırılmaya başla&nbsp;&nbsp;↗</LinkButton>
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
