import Link from "next/link";
import { LinkButton } from "@/components/ui/Button";
import { Lines } from "@/components/ui/Lines";
import { Desk, Mob } from "@/components/ui/Responsive";
import { Band, Eyebrow } from "@/components/ui/Section";
import { copy, loadTexts } from "@/lib/texts";
import { LeadForm } from "@/features/business/components/LeadForm";

const POINTS = ["Şəxsi menecer", "Sonradan ödəniş və vahid hesab-faktura", "Artırılmış bəyan edilmiş dəyər"];

/** Figma "Business lead" (home 2:20218 / mobile 2:20281, business 2:20247). Texts: Səhifə mətnləri › Ümumi bloklar. */
export async function BusinessLeadSection() {
  const t = copy(await loadTexts());
  const eyebrow = t.s("lead_eyebrow", "BİZNESİNİZİN SÜRƏTİNƏ UYĞUN");
  const button = t.s("lead_button", "Birdəfəlik sifariş et");
  return (
    <Band className="lg:py-16">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-14">
        <div className="flex flex-col items-start gap-6 lg:w-[600px] lg:min-w-0 lg:shrink lg:gap-4">
          {eyebrow && <Desk><Eyebrow className="leading-[1.35]">{eyebrow}</Eyebrow></Desk>}
          <h2 className="text-[30px] font-bold leading-[1.4] text-ink lg:text-[42px] lg:leading-[1.35]"><Lines text={t.s("lead_title", "Daim göndərirsiniz?\nBirlikdə böyüyək.")} /></h2>
          <Mob><p className="text-base text-muted">{t.s("lead_text_m", "Ayda 30 çatdırılmadan xüsusi tarif. Şəxsi menecer, sonradan ödəniş və artırılmış bəyan edilmiş dəyər.")}</p></Mob>
          <Desk>
            <p className="text-lg leading-[1.35] text-muted">{t.s("lead_text", "Ayda 30 çatdırılmadan başlayaraq biznesinizə özəl tariflər.")}</p>
            {t.list("lead_points", POINTS).map((x) => (
              <p key={x} className="whitespace-pre text-base font-medium leading-[1.35] text-ink">{`✓  ${x}`}</p>
            ))}
            {button && <LinkButton href="/order" variant="soft" size="lg" className="w-full max-w-[310px]">{button}&nbsp;&nbsp;↗</LinkButton>}
          </Desk>
        </div>
        <LeadForm className="lg:w-[656px] lg:min-w-0 lg:shrink" />
        {button && <Mob><Link href="/order" className="whitespace-pre text-[15px] font-semibold leading-[1.4] text-link">{`${button}  ↗`}</Link></Mob>}
      </div>
    </Band>
  );
}
