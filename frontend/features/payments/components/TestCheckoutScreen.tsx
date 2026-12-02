"use client";
import { Suspense, useEffect, useState } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { Container } from "@/components/ui/Container";
import { btn } from "@/components/ui/Button";
import { ApiError, apiGet, apiSend, errorText } from "@/lib/api/client";
import type { Payment } from "@/lib/api/types";
import { azn } from "@/lib/format";
import { useI18n } from "@/lib/i18n";

/* Checkout of the placeholder card provider (no real money). A real gateway replaces this page with its own
   hosted checkout and confirms the payment to the API by webhook. Not in the Figma file. */

export function TestCheckoutScreen() {
  return (
    <Suspense fallback={null}>
      <TestCheckout />
    </Suspense>
  );
}

function TestCheckout() {
  const id = useSearchParams().get("payment") ?? "";
  const router = useRouter();
  const { lang } = useI18n();
  const [payment, setPayment] = useState<Payment | null>(null);
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    apiGet<Payment>(`/payments/${encodeURIComponent(id)}`, { lang, revalidate: 0 })
      .then(setPayment)
      .catch((e) => (e instanceof ApiError && e.status === 401 ? router.replace("/login") : setError(errorText(e, lang))));
  }, [id, lang, router]);

  const finish = (p: Payment) => router.replace(p.purpose === "order" && p.order ? `/tracking?id=${p.order}` : "/dashboard#balance");

  const choose = async (success: boolean) => {
    setBusy(true);
    try {
      const p = await apiSend<Payment>("POST", `/payments/${id}/test-result`, { success }, lang);
      setPayment(p);
      if (p.status === "succeeded") finish(p);
    } catch (e) {
      setError(errorText(e, lang));
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="bg-surface">
      <Container className="flex justify-center py-16 lg:py-24">
        <div className="flex w-full max-w-[480px] flex-col gap-5 rounded-3xl bg-card p-6 leading-[1.4]">
          <p className="w-fit rounded-xl bg-amber-surface px-3 py-1 text-xs font-semibold text-brand-500">TEST ÖDƏNİŞİ · real pul çıxılmır</p>
          <h1 className="text-[26px] font-bold text-ink">Kartla ödəniş</h1>
          {payment && (
            <>
              <p className="text-[15px] text-muted">{payment.purpose === "order" ? `Sifariş #${payment.order}` : "Balansın artırılması"}</p>
              <p className="text-[40px] font-bold text-ink">{azn(parseFloat(payment.amount))}</p>
              {payment.status === "pending" ? (
                <div className="grid grid-cols-2 gap-3">
                  <button type="button" disabled={busy} onClick={() => choose(true)} className={btn("accent", "lg")}>Uğurlu ödəniş</button>
                  <button type="button" disabled={busy} onClick={() => choose(false)} className={btn("soft", "lg")}>Rədd et</button>
                </div>
              ) : payment.status === "failed" ? (
                <>
                  <p role="alert" className="text-sm font-semibold text-brand-500">{payment.failure_reason ?? "Ödəniş alınmadı."}</p>
                  <Link href={payment.purpose === "order" && payment.order ? `/tracking?id=${payment.order}` : "/dashboard#balance"} className={btn("soft", "lg", "w-full")}>Geri qayıt</Link>
                </>
              ) : (
                <button type="button" onClick={() => finish(payment)} className={btn("accent", "lg", "w-full")}>Ödənildi — davam et</button>
              )}
            </>
          )}
          {error && <p role="alert" className="text-sm font-semibold text-brand-500">{error}</p>}
        </div>
      </Container>
    </div>
  );
}
