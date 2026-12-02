"use client";
import { useState, type FormEvent } from "react";
import clsx from "clsx";
import { btn } from "@/components/ui/Button";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { API_URL, apiPost, errorText } from "@/lib/api/client";
import type { Tracking } from "@/lib/api/types";
import { useI18n } from "@/lib/i18n";
import { dateTime } from "@/features/tracking/format";

/** Proof of delivery and the owner's rating. */
export function Delivered({ t, onRated, mobile }: { t: Tracking; onRated: (t: Tracking) => void; mobile?: boolean }) {
  const d = t.delivered!;
  const photo = d.has_photo ? `${API_URL}/orders/${t.tracking_id}/proof` : null;
  return (
    <section className={clsx("flex flex-col bg-card", mobile ? "gap-4 rounded-[20px] p-5" : "gap-5 rounded-3xl p-6")}>
      <h2 className={clsx("font-bold text-ink", mobile ? "text-[22px]" : "text-2xl")}>Təhvil təsdiqi</h2>
      <div className="flex flex-col gap-6 md:flex-row md:items-start">
        {photo && (
          // eslint-disable-next-line @next/next/no-img-element -- private image from the API, sent with the session cookie
          <img src={photo} alt="Təhvil fotosu" className="h-[180px] w-full rounded-2xl object-cover md:w-[300px] md:shrink-0" />
        )}
        <div className="flex flex-col items-start gap-4">
          <StatusBadge tone="delivered" className="w-[200px]">Çatdırılıb</StatusBadge>
          <p className={clsx("font-semibold text-ink", mobile ? "text-base" : "text-[21px]")}>Təhvil verildi · {dateTime(d.at)}</p>
          {d.received_by && <p className="text-base text-muted">Alıcı: {d.received_by}</p>}
          {photo && <a href={photo} download className="whitespace-pre text-sm font-semibold text-link">{"Təsdiqi yüklə  ↓"}</a>}
        </div>
      </div>
      {t.rating && (
        <p className="text-sm text-ink">
          <span className="font-semibold text-amber-500">{"★".repeat(t.rating.stars)}{"☆".repeat(5 - t.rating.stars)}</span>
          {t.rating.comment ? `  «${t.rating.comment}»` : ""}  · Qiymətiniz üçün təşəkkür edirik.
        </p>
      )}
      {t.can_rate && <RateForm t={t} onRated={onRated} />}
    </section>
  );
}

function RateForm({ t, onRated }: { t: Tracking; onRated: (t: Tracking) => void }) {
  const { lang } = useI18n();
  const [stars, setStars] = useState(0);
  const [comment, setComment] = useState("");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const submit = async (e: FormEvent) => {
    e.preventDefault();
    if (!stars) return setError("Ulduz seçin.");
    setBusy(true);
    try {
      onRated(await apiPost<Tracking>(`/orders/${t.tracking_id}/rating`, { stars, comment: comment.trim() || null }, lang));
    } catch (err) {
      setError(errorText(err, lang));
    } finally {
      setBusy(false);
    }
  };
  return (
    <form onSubmit={submit} className="flex flex-col gap-3 border-t border-line pt-5">
      <p className="text-base font-semibold text-ink">Çatdırılmanı qiymətləndirin</p>
      <div className="flex gap-1" role="radiogroup" aria-label="Qiymət">
        {[1, 2, 3, 4, 5].map((n) => (
          <button key={n} type="button" role="radio" aria-checked={stars === n} aria-label={`${n} ulduz`} onClick={() => setStars(n)}
            className={clsx("text-3xl leading-none", n <= stars ? "text-amber-500" : "text-line")}>★</button>
        ))}
      </div>
      <textarea value={comment} onChange={(e) => setComment(e.target.value)} maxLength={1000} rows={2} placeholder="Şərh (istəyə bağlı)" aria-label="Şərh"
        className="rounded-2xl bg-surface p-3 text-sm text-ink outline-none" />
      {error && <p role="alert" className="text-sm font-semibold text-brand-500">{error}</p>}
      <button type="submit" disabled={busy} className={btn("accent", "md", "self-start")}>Göndər</button>
    </form>
  );
}
