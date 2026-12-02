import clsx from "clsx";
import { Desk, Mob } from "@/components/ui/Responsive";

const CLIENTS = [
  ["ALMA market", "kitab.az", "BLOOM", "evim", "urban.store"],
  ["local coffee", "NOVA shop", "flora", "Bakı print", "freshbox"],
];
const CLIENTS_MOBILE = [["ALMA market", "kitab.az"], ["BLOOM", "urban.store"]];

/** Social proof 2:20217 / 2:20280 — logo rows scroll in opposite directions on desktop */
export function SocialProofSection() {
  return (
    <section className="overflow-hidden bg-surface">
      <div className="mx-auto flex max-w-page flex-col gap-6 px-5 py-10 leading-[1.4] lg:gap-8 lg:px-16 lg:py-14">
        <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-10">
          <p className="text-[52px] font-bold text-link lg:w-[500px] lg:min-w-0 lg:shrink lg:text-[72px] lg:leading-[1.35]">50 000+</p>
          <Mob>
            <p className="text-[21px] font-semibold text-ink">çatdırılma / ay<br />Azərbaycanın hər yerində</p>
            <p className="text-xs text-muted">Nümunə göstərici və tərəfdaşlar</p>
          </Mob>
          <Desk>
            <div className="flex flex-col gap-4">
              <p className="text-[30px] font-bold text-ink">çatdırılma / ay</p>
              <p className="text-sm leading-[1.35] text-muted">Azərbaycanın hər yerində bizneslər üçün.<br />Nümunə göstərici və tərəfdaş adları.</p>
            </div>
          </Desk>
        </div>
        <Mob>
          {CLIENTS_MOBILE.map((row) => (
            <div key={row[0]} className="grid grid-cols-2 gap-4">
              {row.map((l) => <div key={l} className="rounded-[20px] bg-card p-[14px] text-[19px] font-bold text-muted">{l}</div>)}
            </div>
          ))}
        </Mob>
        <Desk>
          {CLIENTS.map((row, r) => (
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
