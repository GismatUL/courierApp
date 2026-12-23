"use client";
import Link from "next/link";
import { CheckCircle2 } from "lucide-react";
import { btn } from "@/components/ui/Button";
import { useMe } from "@/features/auth/useMe";
import type { OrderNotice } from "@/features/auth/session";

/** After an order placed without signing in: what was created. The SMS code already signed the visitor in, so no second code is needed. */
export function OrderNoticeCard({ notice }: { notice: OrderNotice }) {
  const me = useMe();
  return (
    <div role="status" className="flex flex-col gap-3 rounded-3xl bg-brand-surface p-6">
      <p className="flex items-center gap-2 text-xl font-bold text-ink"><CheckCircle2 aria-hidden className="shrink-0 text-emerald-500" size={26} />Sifarişiniz qəbul edildi</p>
      <p className="text-sm text-muted">Sifariş nömrəsi: <b className="text-ink">#{notice.trackingId}</b></p>
      <p className="text-sm text-muted">
        {notice.created
          ? <><b className="whitespace-nowrap text-ink">{notice.phone}</b> nömrəsi üçün hesabınız yaradıldı. Növbəti dəfə bu nömrə və SMS kodu ilə daxil ola bilərsiniz.</>
          : <>Sifariş <b className="whitespace-nowrap text-ink">{notice.phone}</b> nömrəsinin mövcud hesabına əlavə olundu.</>}
      </p>
      {me && (
        <>
          <p className="text-sm text-muted">Nömrəniz təsdiqləndiyi üçün yenidən kod lazım deyil.</p>
          <Link href="/dashboard" className={btn("accent", "lg", "w-full whitespace-pre")}>{"Hesabıma daxil ol  →"}</Link>
        </>
      )}
      <Link href={`/tracking?id=${notice.trackingId}`} className={btn("soft", "lg", "w-full whitespace-pre")}>{"Sifarişi izlə  →"}</Link>
    </div>
  );
}
