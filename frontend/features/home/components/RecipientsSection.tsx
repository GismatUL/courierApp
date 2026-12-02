import Link from "next/link";
import { Band } from "@/components/ui/Section";
import { Desk, Mob } from "@/components/ui/Responsive";

/** Recipients 2:20221 / 2:20284 */
export function RecipientsSection() {
  return (
    <Band tone="subtle" className="leading-[1.4] lg:py-16">
      <Mob>
        <h2 className="text-[30px] font-bold text-ink">Alıcılarınız da<br />rahat olsun.</h2>
        <p className="text-base text-muted">Brendli SMS, canlı izləmə linki və asan vaxt dəyişmə.</p>
        <div className="flex flex-col gap-4 rounded-[20px] bg-card p-5">
          <p className="whitespace-pre text-xs font-semibold text-muted">{"Kuryer.net  ·  İndi"}</p>
          <p className="text-[17px] font-medium text-ink">Salam, Aysel! Bağlamanız 14:42-də gələcək. İzləyin və ya vaxtı dəyişin.</p>
          <Link href="/tracking" className="whitespace-pre text-sm font-semibold text-link">{"kuryer.net/izle/AZ2048  ↗"}</Link>
        </div>
      </Mob>
      <Desk>
        <div className="flex flex-row items-start gap-14">
          <div className="flex w-[600px] min-w-0 shrink flex-col gap-4 rounded-3xl bg-card p-8">
            <p className="whitespace-pre text-xs font-bold text-muted">{"MESAJLAR  ·  Kuryer.net"}</p>
            <div className="flex flex-col gap-4 rounded-3xl bg-brand-surface p-6 text-ink">
              <p className="text-[22px] font-bold">Bağlamanız yoldadır! 📦</p>
              <p className="text-base">Salam, Aysel! Kuryer.net kuryeri təxminən 14:42-də gələcək. Canlı izləyin və ya vaxtı dəyişin.</p>
              <Link href="/tracking" className="text-[15px] font-semibold text-link">kuryer.net/izle/AZ2048&nbsp;&nbsp;↗</Link>
            </div>
          </div>
          <div className="flex w-[656px] min-w-0 shrink flex-col gap-4">
            <h2 className="text-[38px] font-bold text-ink">Alıcılarınız da<br />rahat olsun.</h2>
            <p className="text-lg text-muted">Brendinizin adı ilə SMS, canlı izləmə linki və rahat vaxt dəyişmə. “Kuryer hardadır?” suallarına son.</p>
          </div>
        </div>
      </Desk>
    </Band>
  );
}
