import Link from "next/link";
import { Lines } from "@/components/ui/Lines";
import { Band } from "@/components/ui/Section";
import { Desk, Mob } from "@/components/ui/Responsive";
import type { Copy } from "@/lib/texts";

/** Recipients 2:20221 / 2:20284 */
export function RecipientsSection({ t }: { t: Copy }) {
  const title = t.s("home_recipients_title", "Alıcılarınız da\nrahat olsun.");
  const link = t.s("home_recipients_link", "kuryer.net/izle/AZ2048");
  return (
    <Band tone="subtle" className="leading-[1.4] lg:py-16">
      <Mob>
        <h2 className="text-[30px] font-bold text-ink"><Lines text={title} /></h2>
        <p className="text-base text-muted">{t.s("home_recipients_text_m", "Brendli SMS, canlı izləmə linki və asan vaxt dəyişmə.")}</p>
        <div className="flex flex-col gap-4 rounded-[20px] bg-card p-5">
          <p className="whitespace-pre text-xs font-semibold text-muted">{"Kuryer.net  ·  İndi"}</p>
          <p className="text-[17px] font-medium text-ink">{t.s("home_recipients_sms_text_m", "Salam, Aysel! Bağlamanız 14:42-də gələcək. İzləyin və ya vaxtı dəyişin.")}</p>
          {link && <Link href="/tracking" className="whitespace-pre text-sm font-semibold text-link">{`${link}  ↗`}</Link>}
        </div>
      </Mob>
      <Desk>
        <div className="flex flex-row items-start gap-14">
          <div className="flex w-[600px] min-w-0 shrink flex-col gap-4 rounded-3xl bg-card p-8">
            <p className="whitespace-pre text-xs font-bold text-muted">{"MESAJLAR  ·  Kuryer.net"}</p>
            <div className="flex flex-col gap-4 rounded-3xl bg-brand-surface p-6 text-ink">
              <p className="text-[22px] font-bold">{t.s("home_recipients_sms_title", "Bağlamanız yoldadır! 📦")}</p>
              <p className="text-base">{t.s("home_recipients_sms_text", "Salam, Aysel! Kuryer.net kuryeri təxminən 14:42-də gələcək. Canlı izləyin və ya vaxtı dəyişin.")}</p>
              {link && <Link href="/tracking" className="text-[15px] font-semibold text-link">{link}&nbsp;&nbsp;↗</Link>}
            </div>
          </div>
          <div className="flex w-[656px] min-w-0 shrink flex-col gap-4">
            <h2 className="text-[38px] font-bold text-ink"><Lines text={title} /></h2>
            <p className="text-lg text-muted">{t.s("home_recipients_text", "Brendinizin adı ilə SMS, canlı izləmə linki və rahat vaxt dəyişmə. “Kuryer hardadır?” suallarına son.")}</p>
          </div>
        </div>
      </Desk>
    </Band>
  );
}
