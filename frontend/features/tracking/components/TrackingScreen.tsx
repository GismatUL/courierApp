"use client";
import { Suspense, useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { Container } from "@/components/ui/Container";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { btn } from "@/components/ui/Button";
import { ApiError, apiGet, errorText } from "@/lib/api/client";
import type { OrderStatus, Tracking } from "@/lib/api/types";
import { azn } from "@/lib/format";
import { useI18n } from "@/lib/i18n";
import { RouteMap } from "@/features/orders/components/RouteMap";
import { useTrackedRoute } from "@/features/orders/useRoute";
import { CourierCard, EtaCard, PayButton, Route, Steps } from "@/features/tracking/components/TrackingCards";
import { Delivered } from "@/features/tracking/components/Delivered";
import { TrackingLookup } from "@/features/tracking/components/TrackingLookup";
import { TrackingMobile } from "@/features/tracking/components/TrackingMobile";
import { PAY_STATUS, PAYMENT, TONE } from "@/features/tracking/format";

/* Figma frame "03 · Sifarişi izlə" (2:20235), mobile 13 (2:20298). Data: GET /track/{id}, refreshed every 15 s
   while a courier has the order. There is no live GPS yet: the map shows the route, not the courier, and the ETA is an estimate. */

const POLL_MS = 15_000;
const HEADLINE: Record<OrderStatus, string> = {
  searching: "Kuryer axtarılır.",
  assigned: "Kuryer yoldadır.",
  picked_up: "Bağlamanız yoldadır.",
  delivered: "Bağlamanız çatdırıldı.",
  cancelled: "Sifariş ləğv edilib.",
};

export function TrackingScreen() {
  return (
    <Suspense fallback={null}>
      <TrackingView />
    </Suspense>
  );
}

function TrackingView() {
  const id = (useSearchParams().get("id") ?? "").trim().toUpperCase().replace(/^#/, "");
  const { lang } = useI18n();
  const [data, setData] = useState<Tracking | null>(null);
  const [error, setError] = useState("");
  const [copied, setCopied] = useState(false);

  const load = useCallback(async () => {
    if (!id) return;
    try {
      setData(await apiGet<Tracking>(`/track/${encodeURIComponent(id)}`, { lang, revalidate: 0 }));
      setError("");
    } catch (e) {
      setData(null);
      setError(e instanceof ApiError && e.status === 404 ? "Bu nömrə ilə sifariş tapılmadı." : errorText(e, lang));
    }
  }, [id, lang]);

  useEffect(() => {
    load();
  }, [load]);
  const open = data?.status.code === "searching" || data?.status.code === "assigned" || data?.status.code === "picked_up";
  useEffect(() => {
    if (!open) return;
    const timer = setInterval(load, POLL_MS);
    return () => clearInterval(timer);
  }, [open, load]);

  const route = useTrackedRoute(data?.tracking_id, lang);

  const share = async () => {
    try {
      await navigator.clipboard.writeText(window.location.href);
      setCopied(true);
      setTimeout(() => setCopied(false), 2000);
    } catch {}
  };

  if (!id || (!data && error)) return <TrackingLookup initial={id} error={error} />;
  if (!data) return <div className="min-h-[60vh] bg-surface" aria-busy />;

  return (
    <>
      <TrackingMobile t={data} route={route} share={share} copied={copied} onRated={setData} />
      <div className="hidden bg-surface lg:block">
        <Container className="flex flex-col gap-7 pb-16 pt-10 leading-[1.4]">
          <p className="whitespace-pre text-[13px] font-medium text-muted">
            {data.is_owner ? <Link href="/dashboard" className="hover:text-ink">Sifarişlərim</Link> : "Sifarişi izlə"}{`  /  #${data.tracking_id}`}
          </p>
          <div className="flex flex-col gap-4 md:flex-row md:items-start">
            <h1 className="text-[32px] font-bold text-ink md:w-[900px] md:shrink-0 md:text-[40px]">{HEADLINE[data.status.code]}</h1>
            <button type="button" onClick={share} className={btn("soft", "lg", "w-full whitespace-pre md:w-[396px]")}>
              {copied ? "Link kopyalandı ✓" : "İzləmə linkini paylaş  ↗"}
            </button>
          </div>

          <div className="flex flex-col gap-8 lg:flex-row lg:items-start">
            <div className="flex min-w-0 flex-col gap-4 lg:w-[840px] lg:min-w-0 lg:shrink">
              <RouteMap route={route} empty="Marşrut yüklənir…" className="h-[480px] w-full !rounded-3xl" />
              <EtaCard t={data} />
              <div className="flex flex-col gap-5 rounded-3xl bg-card p-6">
                <h2 className="text-[23px] font-bold text-ink">Marşrut</h2>
                <Route t={data} />
                {data.is_owner && data.total && (
                  <p className="text-base font-semibold text-ink">{`Ödəniş: ${azn(parseFloat(data.total))} · ${PAYMENT[data.payment_method ?? ""] ?? data.payment_method}${PAY_STATUS[data.payment_status ?? ""] ?? ""}`}</p>
                )}
                {data.can_pay && <PayButton trackingId={data.tracking_id} />}
              </div>
            </div>

            <div className="flex flex-col gap-4 lg:w-[440px] lg:min-w-0 lg:shrink">
              <CourierCard t={data} />
              <div className="flex flex-col gap-5 rounded-3xl bg-card p-6">
                <h2 className="text-[23px] font-bold text-ink">Sifariş #{data.tracking_id}</h2>
                <StatusBadge tone={TONE[data.status.code]} className="w-[200px]">{data.status.label}</StatusBadge>
                <Steps t={data} />
              </div>
              <div className="flex flex-col gap-5 rounded-3xl bg-brand-surface p-6">
                <h2 className="text-xl font-bold text-ink">Alıcı üçün də rahatdır</h2>
                <p className="text-[15px] text-muted">Hesaba daxil olmadan canlı izləmə: bu səhifənin linkini alıcıya göndərin.</p>
                <a href="tel:+994124000000" className={btn("soft", "lg", "w-full")}>09:00–19:00 dəstək</a>
              </div>
            </div>
          </div>

          {data.delivered && <Delivered t={data} onRated={setData} />}
        </Container>
      </div>
    </>
  );
}
