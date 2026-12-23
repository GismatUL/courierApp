import Link from "next/link";
import { btn } from "@/components/ui/Button";
import { StatusBadge } from "@/components/ui/StatusBadge";
import type { Tracking } from "@/lib/api/types";
import { azn } from "@/lib/format";
import { RouteMap } from "@/features/orders/components/RouteMap";
import type { RouteLine } from "@/features/orders/useRoute";
import { CourierCard, EtaCard, PayButton, Route, Steps } from "@/features/tracking/components/TrackingCards";
import { Delivered } from "@/features/tracking/components/Delivered";
import { PAY_STATUS, PAYMENT, TONE } from "@/features/tracking/format";

const mCard = "flex flex-col gap-4 rounded-[20px] bg-card p-5 leading-[1.4]";

/** Figma frame "13 · Mobil / İzləmə" (2:20298): app header 2:20299, map 2:20300, details 2:20301. */
export function TrackingMobile({ t, route, share, copied, onRated }: { t: Tracking; route: RouteLine; share: () => void; copied: boolean; onRated: (t: Tracking) => void }) {
  return (
    <div className="bg-surface text-ink lg:hidden">
      <header className="sticky top-0 z-40 flex flex-col items-start gap-6 bg-card px-5 py-6 leading-[1.4]">
        <div className="flex w-full items-start gap-4">
          <Link href={t.is_owner ? "/dashboard" : "/tracking"} className="flex-1 whitespace-pre text-lg font-bold">{`←  Sifariş #${t.tracking_id}`}</Link>
          <button type="button" onClick={share} className="text-xs font-semibold text-link">{copied ? "Kopyalandı ✓" : "Paylaş ↗"}</button>
        </div>
        <StatusBadge tone={TONE[t.status.code]} className="w-[170px]">{t.status.label}</StatusBadge>
      </header>
      <section className="flex flex-col gap-6 bg-card px-5 py-6">
        <RouteMap route={route} empty="Marşrut yüklənir…" className="h-[240px] w-full" />
        <EtaCard t={t} mobile />
      </section>
      <div className="flex flex-col gap-6 px-5 py-6">
        <CourierCard t={t} mobile />
        <div className={mCard}>
          <h2 className="text-[21px] font-bold">Çatdırılma mərhələləri</h2>
          <Steps t={t} mobile />
        </div>
        <div className={mCard}>
          <h2 className="text-[23px] font-bold">Marşrut</h2>
          <Route t={t} mobile />
          {t.is_owner && t.total && <p className="text-sm font-semibold">{`Ödəniş: ${azn(parseFloat(t.total))} · ${PAYMENT[t.payment_method ?? ""] ?? t.payment_method}${PAY_STATUS[t.payment_status ?? ""] ?? ""}`}</p>}
          {t.can_pay && <PayButton trackingId={t.tracking_id} />}
        </div>
        {t.delivered && <Delivered t={t} onRated={onRated} mobile />}
        <a href="tel:+994124000000" className={btn("soft", "lg", "w-full")}>09:00–19:00 dəstək</a>
      </div>
    </div>
  );
}
