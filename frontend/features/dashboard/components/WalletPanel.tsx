"use client";
import { useEffect, useState, type FormEvent, type ReactNode } from "react";
import clsx from "clsx";
import { btn } from "@/components/ui/Button";
import { apiGet, apiPost, errorText } from "@/lib/api/client";
import type { Checkout, WalletInfo } from "@/lib/api/types";
import { azn } from "@/lib/format";
import type { Lang } from "@/lib/i18n";
import { Panel, pill } from "@/features/dashboard/components/Panel";

const when = (iso: string) =>
  new Intl.DateTimeFormat("az-AZ", { timeZone: "Asia/Baku", day: "2-digit", month: "2-digit", hour: "2-digit", minute: "2-digit", hour12: false }).format(new Date(iso));

/** GET /wallet: balance and its latest 10 movements. */
export function useWallet(lang: Lang, enabled: boolean) {
  const [wallet, setWallet] = useState<WalletInfo | null>(null);
  useEffect(() => {
    if (!enabled) return;
    apiGet<WalletInfo>("/wallet", { lang, revalidate: 0 }).then(setWallet).catch(() => setWallet(null));
  }, [lang, enabled]);
  return wallet;
}

/** Balance, card top-up (today through the test provider) and history; `children` = invoices for businesses. */
export function WalletPanel({ lang, wallet, canTopUp, title, children }: { lang: Lang; wallet: WalletInfo | null; canTopUp: boolean; title: string; children?: ReactNode }) {
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  const topUp = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const amount = parseFloat(String(new FormData(e.currentTarget).get("amount")).replace(",", "."));
    setBusy(true);
    try {
      const checkout = await apiPost<Checkout>("/wallet/top-up", { amount }, lang);
      window.location.assign(checkout.checkout_url);
    } catch (err) {
      setError(errorText(err, lang));
      setBusy(false);
    }
  };

  return (
    <Panel id="balance" title={title}>
      <p className="whitespace-pre text-[22px] font-semibold text-link">{`Mövcud balans    ${wallet ? azn(parseFloat(wallet.balance)) : "—"}`}</p>
      {canTopUp && (
        <form onSubmit={topUp} className="flex gap-3">
          <input name="amount" required inputMode="decimal" pattern="[0-9]+([.,][0-9]{1,2})?" placeholder="Məbləğ, ₼" aria-label="Artırılacaq məbləğ" className={clsx(pill, "min-w-0 flex-1")} />
          <button type="submit" disabled={busy} className={btn("soft", "md", "whitespace-pre")}>{"Balansı artır  ↗"}</button>
        </form>
      )}
      {error && <p role="alert" className="text-sm font-semibold text-brand-500">{error}</p>}
      {wallet && wallet.transactions.length > 0 && (
        <ul className="flex flex-col gap-2 text-sm">
          {wallet.transactions.map((t) => {
            const value = parseFloat(t.amount);
            return (
              <li key={t.id} className="flex items-start justify-between gap-3">
                <span className="text-ink">{t.label}<span className="block text-[13px] text-muted">{[when(t.created_at), t.note].filter(Boolean).join(" · ")}</span></span>
                <span className={clsx("whitespace-nowrap font-semibold", value < 0 ? "text-ink" : "text-[#087F5B]")}>{`${value > 0 ? "+" : ""}${azn(value)}`}</span>
              </li>
            );
          })}
        </ul>
      )}
      {children}
    </Panel>
  );
}
