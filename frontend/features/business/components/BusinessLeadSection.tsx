import Link from "next/link";
import { LinkButton } from "@/components/ui/Button";
import { Desk, Mob } from "@/components/ui/Responsive";
import { Band, Eyebrow } from "@/components/ui/Section";
import { LeadForm } from "@/features/business/components/LeadForm";

/** Figma "Business lead" (home 2:20218 / mobile 2:20281, business 2:20247). */
export function BusinessLeadSection() {
  return (
    <Band className="lg:py-16">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-14">
        <div className="flex flex-col items-start gap-6 lg:w-[600px] lg:min-w-0 lg:shrink lg:gap-4">
          <Desk><Eyebrow className="leading-[1.35]">BİZNESİNİZİN SÜRƏTİNƏ UYĞUN</Eyebrow></Desk>
          <h2 className="text-[30px] font-bold leading-[1.4] text-ink lg:text-[42px] lg:leading-[1.35]">Daim göndərirsiniz?<br />Birlikdə böyüyək.</h2>
          <Mob><p className="text-base text-muted">Ayda 30 çatdırılmadan xüsusi tarif. Şəxsi menecer, sonradan ödəniş və artırılmış bəyan edilmiş dəyər.</p></Mob>
          <Desk>
            <p className="text-lg leading-[1.35] text-muted">Ayda 30 çatdırılmadan başlayaraq biznesinizə özəl tariflər.</p>
            {["Şəxsi menecer", "Sonradan ödəniş və vahid hesab-faktura", "Artırılmış bəyan edilmiş dəyər"].map((x) => (
              <p key={x} className="whitespace-pre text-base font-medium leading-[1.35] text-ink">{`✓  ${x}`}</p>
            ))}
            <LinkButton href="/order" variant="soft" size="lg" className="w-full max-w-[310px]">Birdəfəlik sifariş et&nbsp;&nbsp;↗</LinkButton>
          </Desk>
        </div>
        <LeadForm className="lg:w-[656px] lg:min-w-0 lg:shrink" />
        <Mob><Link href="/order" className="whitespace-pre text-[15px] font-semibold leading-[1.4] text-link">{"Birdəfəlik sifariş et  ↗"}</Link></Mob>
      </div>
    </Band>
  );
}
