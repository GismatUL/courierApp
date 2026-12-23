import Link from "next/link";
import { CheckCircle2 } from "lucide-react";
import { btn } from "@/components/ui/Button";
import { Container } from "@/components/ui/Container";
import type { Order } from "@/lib/api/types";
import { azn } from "@/lib/format";
import { amount } from "@/features/pricing/quote";

/** Confirmation after the order is placed; an unpaid card order offers the checkout first. */
export function OrderPlaced({ order: placed, error: placeError, account, onPay }: {
  order: Order; error: string; onPay: () => void;
  /** Ordered without signing in: the confirmed number, and whether an account was opened for it. */
  account?: { phone: string; created: boolean } | null;
}) {
  return (
    <Container className="py-20">
      <div className="mx-auto max-w-lg rounded-3xl bg-card p-8 text-center">
        <CheckCircle2 className="mx-auto text-emerald-500" size={56} />
        <h1 className="mt-4 text-[30px] font-bold leading-[1.4]">Sifariş qəbul edildi</h1>
        <p className="mt-2 text-muted">Sifariş nömrəsi <b className="text-ink">#{placed.tracking_id}</b> · {azn(amount(placed.total))}</p>
        <p className="mt-1 text-muted">
          {placed.can_pay ? "Kartla ödənişdən sonra kuryer təyin ediləcək." : `${placed.status.label}. İzləmə linkini alıcıya da göndərə bilərsiniz.`}
          {placed.payment_status === "paid" && " Məbləğ balansdan çıxıldı."}
        </p>
        {account?.created && <p className="mt-1 text-muted"><b className="whitespace-nowrap text-ink">{account.phone}</b> nömrəsi üçün hesabınız yaradıldı.</p>}
        {placeError && <p role="alert" className="mt-2 text-sm font-semibold text-brand-500">{placeError}</p>}
        {placed.can_pay && (
          <button type="button" onClick={onPay} className={btn("accent", "lg", "mt-6 w-full")}>
            Kartla ödə&nbsp;&nbsp;→
          </button>
        )}
        <Link href={`/tracking?id=${placed.tracking_id}`} className={btn(placed.can_pay ? "soft" : "accent", "lg", placed.can_pay ? "mt-3 w-full" : "mt-6 w-full")}>Sifarişi izlə&nbsp;&nbsp;→</Link>
        <Link href="/dashboard" className={btn("soft", "lg", "mt-3 w-full")}>Sifarişlərim</Link>
      </div>
    </Container>
  );
}
