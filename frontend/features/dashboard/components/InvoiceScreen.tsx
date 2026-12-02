"use client";
import { useEffect, useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { btn } from "@/components/ui/Button";
import { ApiError, apiGet, errorText } from "@/lib/api/client";
import type { Invoice } from "@/lib/api/types";
import { azn } from "@/lib/format";
import { useI18n } from "@/lib/i18n";
import { monthName } from "@/features/dashboard/components/BusinessPanels";

/** Printable monthly statement ("Çap et" → the browser's print / save as PDF). Not in the Figma file. */
const PAYMENT: Record<string, string> = { cash: "Nağd", card: "Bank kartı", balance: "Balans" };
const day = (iso: string | null) => (iso ? new Intl.DateTimeFormat("az-AZ", { timeZone: "Asia/Baku", day: "2-digit", month: "2-digit", year: "numeric" }).format(new Date(iso)) : "");

export function InvoiceScreen() {
  const { number } = useParams<{ number: string }>();
  const router = useRouter();
  const { lang } = useI18n();
  const [invoice, setInvoice] = useState<Invoice | null>(null);
  const [error, setError] = useState("");

  useEffect(() => {
    apiGet<Invoice>(`/invoices/${encodeURIComponent(number)}`, { lang, revalidate: 0 })
      .then(setInvoice)
      .catch((e) => (e instanceof ApiError && e.status === 401 ? router.replace("/login") : setError(e instanceof ApiError && e.status === 404 ? "Hesab-faktura tapılmadı." : errorText(e, lang))));
  }, [number, lang, router]);

  if (error) return <p className="p-10 text-center text-brand-500">{error}</p>;
  if (!invoice) return null;

  return (
    <div className="mx-auto flex max-w-[900px] flex-col gap-8 bg-card p-6 leading-[1.4] text-ink print:max-w-none print:p-0 lg:my-10 lg:rounded-3xl lg:p-10">
      <div className="flex items-center justify-between gap-4 print:hidden">
        <Link href="/dashboard#balance" className="text-sm font-semibold text-muted hover:text-ink">← Kabinet</Link>
        <button type="button" onClick={() => window.print()} className={btn("accent", "md")}>Çap et / PDF</button>
      </div>
      <header className="flex flex-col justify-between gap-6 sm:flex-row">
        <div>
          <p className="text-2xl font-bold">KURYER.NET</p>
          <p className="text-sm text-muted">info@kuryer.net · (+994 12) 400 00 00</p>
        </div>
        <div className="sm:text-right">
          <p className="text-xl font-bold">Hesab-faktura {invoice.number}</p>
          <p className="text-sm text-muted">{`Dövr: ${monthName(invoice.period)} · Tarix: ${day(invoice.issued_at)}`}</p>
        </div>
      </header>
      <section>
        <p className="text-sm text-muted">Müştəri</p>
        <p className="font-semibold">{invoice.client.name ?? invoice.client.phone}</p>
        <p className="text-sm text-muted">{[invoice.client.phone, invoice.client.email].filter(Boolean).join(" · ")}</p>
      </section>
      <table className="w-full text-left text-sm">
        <thead className="border-b border-line text-xs text-muted">
          <tr><th className="py-2">Sifariş</th><th className="py-2">Tarix</th><th className="py-2">Marşrut</th><th className="py-2">Ödəniş</th><th className="py-2 text-right">Məbləğ</th></tr>
        </thead>
        <tbody>
          {invoice.orders.map((o) => (
            <tr key={o.tracking_id} className="border-b border-line align-top">
              <td className="py-2 font-mono">{o.tracking_id}</td>
              <td className="whitespace-nowrap py-2">{day(o.delivered_at)}</td>
              <td className="py-2">{`${o.from ?? ""} → ${o.to}`}<br /><span className="text-muted">{o.vehicle}</span></td>
              <td className="py-2">{PAYMENT[o.payment_method] ?? o.payment_method}</td>
              <td className="whitespace-nowrap py-2 text-right">{azn(parseFloat(o.total))}</td>
            </tr>
          ))}
        </tbody>
      </table>
      <section className="ml-auto flex w-full max-w-[320px] flex-col gap-1 text-sm">
        {Object.entries(invoice.totals_by_method).map(([m, sum]) => (
          <p key={m} className="flex justify-between text-muted"><span>{PAYMENT[m] ?? m}</span><span>{azn(parseFloat(sum))}</span></p>
        ))}
        <p className="flex justify-between border-t border-line pt-2 text-base font-bold"><span>{`Cəmi (${invoice.orders_count} sifariş)`}</span><span>{azn(parseFloat(invoice.total))}</span></p>
      </section>
    </div>
  );
}
