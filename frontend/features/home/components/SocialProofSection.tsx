import clsx from "clsx";
import { Desk, Mob } from "@/components/ui/Responsive";
import { Lines } from "@/components/ui/Lines";
import type { Copy } from "@/lib/texts";

const PARTNERS = ["ALMA market", "kitab.az", "BLOOM", "evim", "urban.store", "local coffee", "NOVA shop", "flora", "Bakı print", "freshbox"];

/** Social proof 2:20217 / 2:20280 — logo rows scroll in opposite directions on desktop. Figures and partners: admin. */
export function SocialProofSection({ t }: { t: Copy }) {
  const partners = t.list("home_partners", PARTNERS);
  const half = Math.ceil(partners.length / 2);
  const rows = [partners.slice(0, half), partners.slice(half)].filter((r) => r.length);
  const mobile = [partners.slice(0, 2), partners.slice(2, 4)].filter((r) => r.length);
  const note = t.s("home_stat_note", "Azərbaycanın hər yerində bizneslər üçün.\nNümunə göstərici və tərəfdaş adları.");
  const noteMobile = t.s("home_stat_note_m", "Nümunə göstərici və tərəfdaşlar");
  return (
    <section className="overflow-hidden bg-surface">
      <div className="mx-auto flex max-w-page flex-col gap-6 px-5 py-10 leading-[1.4] lg:gap-8 lg:px-16 lg:py-14">
        <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-10">
          <p className="text-[52px] font-bold text-link lg:w-[500px] lg:min-w-0 lg:shrink lg:text-[72px] lg:leading-[1.35]">{t.s("home_stat_value", "50 000+")}</p>
          <Mob>
            <p className="text-[21px] font-semibold text-ink">{t.s("home_stat_label", "çatdırılma / ay")}<br />{t.s("home_stat_region_m", "Azərbaycanın hər yerində")}</p>
            {noteMobile && <p className="text-xs text-muted">{noteMobile}</p>}
          </Mob>
          <Desk>
            <div className="flex flex-col gap-4">
              <p className="text-[30px] font-bold text-ink">{t.s("home_stat_label", "çatdırılma / ay")}</p>
              {note && <p className="text-sm leading-[1.35] text-muted"><Lines text={note} /></p>}
            </div>
          </Desk>
        </div>
        <Mob>
          {mobile.map((row) => (
            <div key={row[0]} className="grid grid-cols-2 gap-4">
              {row.map((l) => <div key={l} className="rounded-[20px] bg-card p-[14px] text-[19px] font-bold text-muted">{l}</div>)}
            </div>
          ))}
        </Mob>
        <Desk>
          {rows.map((row, r) => (
            <div key={r} className="overflow-hidden">
              <div className={clsx("flex w-max gap-6 hover:[animation-play-state:paused]", r === 0 ? "animate-marquee" : "animate-marquee-rev")}>
                {[...row, ...row, ...row, ...row].map((l, i) => (
                  <div key={i} aria-hidden={i >= row.length} className="w-[243px] shrink-0 rounded-3xl bg-card p-6 text-[23px] font-bold leading-[1.35] text-muted">{l}</div>
                ))}
              </div>
            </div>
          ))}
        </Desk>
      </div>
    </section>
  );
}
