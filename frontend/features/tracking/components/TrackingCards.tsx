"use client";
import { useState } from "react";
import clsx from "clsx";
import { btn } from "@/components/ui/Button";
import { errorText } from "@/lib/api/client";
import type { Tracking } from "@/lib/api/types";
import { azn } from "@/lib/format";
import { useI18n } from "@/lib/i18n";
import { payOrder } from "@/features/payments/api";
import { clock, dateTime, initials, letter } from "@/features/tracking/format";

/** An unpaid card order: a new checkout (the courier is assigned only after payment). */
export function PayButton({ trackingId }: { trackingId: string }) {
  const { lang } = useI18n();
  const [error, setError] = useState("");
  return (
    <>
      <p className="text-sm text-muted">Kartla ödənişdən sonra kuryer təyin ediləcək.</p>
      <button type="button" onClick={() => payOrder(trackingId, lang).catch((e) => setError(errorText(e, lang)))} className={btn("accent", "lg", "w-full")}>
        Kartla ödə
      </button>
      {error && <p role="alert" className="text-sm font-semibold text-brand-500">{error}</p>}
    </>
  );
}

export function EtaCard({ t, mobile }: { t: Tracking; mobile?: boolean }) {
  const [big, small] = t.eta
    ? [`${t.eta.minutes} dəqiqə`, `Təxmini çatma vaxtı ${clock(t.eta.at)} · məlumatlar yenilənir`]
    : t.status.code === "searching"
      ? ["Kuryer axtarılır", "Kuryer təyin olunanda çatma vaxtı burada görünəcək."]
      : t.status.code === "delivered"
        ? ["Çatdırıldı", dateTime(t.delivered?.at ?? null)]
        : ["Ləğv edilib", t.cancel_reason ?? ""];
  return (
    <div className={clsx("flex flex-col text-white", mobile ? "gap-4 rounded-[20px] p-5" : "gap-5 rounded-3xl p-6", t.status.code === "cancelled" ? "bg-night" : "bg-brand-500")} aria-live="polite">
      <p className={clsx("font-bold", mobile ? "text-[36px]" : "text-[48px]")}>{big}</p>
      {small && <p className={clsx("font-medium", mobile ? "text-sm" : "text-base")}>{small}</p>}
    </div>
  );
}

export function Route({ t, mobile }: { t: Tracking; mobile?: boolean }) {
  const picked = t.steps.find((s) => s.code === "picked_up");
  return (
    <>
      {t.stops.map((s, i) => {
        const detail = s.kind === "pickup"
          ? picked?.at ? `Götürüldü · ${clock(picked.at)}` : "Götürülmə nöqtəsi"
          : [s.contact_name, s.contact_phone].filter(Boolean).join(" · ") || "Çatdırılma nöqtəsi";
        return (
          <div key={s.position} className={clsx("flex gap-3 font-medium text-ink", mobile ? "text-[15px]" : "text-base")}>
            <span className="w-5 shrink-0 font-semibold">{letter(i)}</span>
            <span className="flex flex-col">
              <span>{s.address}</span>
              <span className="text-sm text-muted">{detail}</span>
              {t.is_owner && s.cash_amount && parseFloat(s.cash_amount) > 0 && (
                <span className="text-sm text-muted">{`${s.kind === "pickup" ? "Kuryer ödəyir" : "Alıcıdan toplanacaq"}: ${azn(parseFloat(s.cash_amount))}`}</span>
              )}
            </span>
          </div>
        );
      })}
    </>
  );
}

export function CourierCard({ t, mobile }: { t: Tracking; mobile?: boolean }) {
  const c = t.courier;
  if (!c) {
    return (
      <div className={clsx("flex flex-col bg-card", mobile ? "gap-4 rounded-[20px] p-5" : "gap-5 rounded-3xl p-6")}>
        <p className="text-[19px] font-bold text-ink">Kuryer</p>
        <p className="text-sm text-muted">{t.status.code === "cancelled" ? "Sifariş ləğv edilib." : "Ən yaxın kuryer axtarılır. Adətən bir neçə dəqiqə çəkir."}</p>
      </div>
    );
  }
  const figures = [c.rating !== null ? `★ ${c.rating.toFixed(1).replace(".", ",")}` : null, `${c.deliveries.toLocaleString("az-AZ")} çatdırılma`].filter(Boolean).join("  ·  ");
  return (
    <div className={clsx("flex flex-col bg-card", mobile ? "gap-4 rounded-[20px] p-5" : "gap-5 rounded-3xl p-6")}>
      <div className="flex items-center gap-4">
        <span className={clsx("flex shrink-0 items-center justify-center rounded-full bg-brand-surface font-bold text-link", mobile ? "h-16 w-16 text-xl" : "h-20 w-20 text-2xl")} aria-hidden>
          {initials(c.name)}
        </span>
        <div className="flex flex-col gap-2">
          <p className={clsx("font-bold text-ink", mobile ? "text-[19px]" : "text-[22px]")}>{c.name}</p>
          <p className="whitespace-pre text-sm font-medium text-muted">{figures}</p>
        </div>
      </div>
      {(c.car_type || c.car_number) && <p className="text-[15px] font-medium text-ink">{[c.car_type, c.car_number].filter(Boolean).join(" · ")}</p>}
      {c.phone && (
        <div className="grid grid-cols-2 gap-3">
          <a href={`tel:${c.phone}`} className={btn("soft", "lg", "whitespace-pre")}>{"☎  Zəng et"}</a>
          <a href={`sms:${c.phone}`} className={btn("soft", "lg", "whitespace-pre")}>{"↗  Yaz"}</a>
        </div>
      )}
    </div>
  );
}

export function Steps({ t, mobile }: { t: Tracking; mobile?: boolean }) {
  return (
    <ol className={clsx("flex flex-col", mobile ? "gap-3" : "gap-5")}>
      {t.steps.map((s) => (
        <li key={s.code} className="flex flex-col gap-1">
          <span className={clsx("whitespace-pre font-semibold", mobile ? "text-base" : "text-[17px]",
            s.state === "done" ? "text-[#087F5B]" : s.state === "current" ? "text-link" : s.state === "cancelled" ? "text-brand-500" : "text-muted")}>
            {`${s.state === "done" ? "✓" : s.state === "current" ? "●" : s.state === "cancelled" ? "✕" : "○"}  ${s.label}`}
          </span>
          <span className={clsx("text-muted", mobile ? "text-xs" : "text-[13px]")}>
            {s.at ? clock(s.at) : s.code === "delivered" && t.eta ? `Təxmini ${clock(t.eta.at)}` : ""}
          </span>
        </li>
      ))}
    </ol>
  );
}
