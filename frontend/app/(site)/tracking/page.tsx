"use client";
import { Suspense, useCallback, useEffect, useState, type FormEvent } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import clsx from "clsx";
import { BakuMap } from "@/components/BakuMap";
import { Container, StatusBadge, btn, type StatusTone } from "@/components/ui";
import { API_URL, ApiError, apiGet, apiPost, errorText, payOrder, type OrderStatus, type Tracking } from "@/lib/api";
import { azn } from "@/lib/pricing";
import { useI18n } from "@/lib/i18n";

/* Figma frame "03 · Sifarişi izlə" (2:20235), mobile 13 (2:20298). Data: GET /track/{id}, refreshed every 15 s
   while a courier has the order. There is no live GPS yet: the map stays schematic and the ETA is an estimate. */

const POLL_MS = 15_000;
const TONE: Record<OrderStatus, StatusTone> = { searching: "searching", assigned: "onway", picked_up: "onway", delivered: "delivered", cancelled: "cancelled" };
const HEADLINE: Record<OrderStatus, string> = {
  searching: "Kuryer axtarılır.",
  assigned: "Kuryer yoldadır.",
  picked_up: "Bağlamanız yoldadır.",
  delivered: "Bağlamanız çatdırıldı.",
  cancelled: "Sifariş ləğv edilib.",
};
const PAYMENT: Record<string, string> = { cash: "Nağd", card: "Bank kartı", balance: "Balans" };
const PAY_STATUS: Record<string, string> = { pending: " · ödənilməyib", paid: " · ödənilib", refunded: " · balansa qaytarılıb" };

/** An unpaid card order: a new checkout (the courier is assigned only after payment). */
function PayButton({ trackingId }: { trackingId: string }) {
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
const letter = (i: number) => String.fromCharCode(65 + i);

const clock = (iso: string | null) =>
  iso ? new Intl.DateTimeFormat("az-AZ", { timeZone: "Asia/Baku", hour: "2-digit", minute: "2-digit", hour12: false }).format(new Date(iso)) : "";
const dateTime = (iso: string | null) =>
  iso ? new Intl.DateTimeFormat("az-AZ", { timeZone: "Asia/Baku", day: "numeric", month: "long", hour: "2-digit", minute: "2-digit", hour12: false }).format(new Date(iso)) : "";
const initials = (name: string) => name.split(" ").map((w) => w[0]).slice(0, 2).join("").toUpperCase();

export default function TrackingPage() {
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

  const share = async () => {
    try {
      await navigator.clipboard.writeText(window.location.href);
      setCopied(true);
      setTimeout(() => setCopied(false), 2000);
    } catch {}
  };

  if (!id || (!data && error)) return <Lookup initial={id} error={error} />;
  if (!data) return <div className="min-h-[60vh] bg-surface" aria-busy />;

  return (
    <>
      <TrackingMobile t={data} share={share} copied={copied} onRated={setData} />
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
              <div className="overflow-hidden rounded-[33.6px]">
                <BakuMap width={840} eta={data.eta ? `${data.eta.minutes} dəq` : "—"} className="max-w-full" />
              </div>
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

/** Tracking number form, shown without ?id= or when the number is unknown. */
function Lookup({ initial, error }: { initial: string; error: string }) {
  const router = useRouter();
  const submit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const value = String(new FormData(e.currentTarget).get("id") ?? "").trim().toUpperCase().replace(/^#/, "");
    if (value) router.push(`/tracking?id=${encodeURIComponent(value)}`);
  };
  return (
    <div className="bg-surface">
      <Container className="flex justify-center py-16 lg:py-24">
        <form onSubmit={submit} className="flex w-full max-w-[520px] flex-col gap-5 rounded-3xl bg-card p-6 leading-[1.4]">
          <h1 className="text-[28px] font-bold text-ink">Sifarişi izlə</h1>
          <p className="text-[15px] text-muted">Sifariş nömrəsini daxil edin (məs. KN7X4K2QPA). Nömrə sifariş təsdiqində və kabinetinizdədir.</p>
          <input name="id" defaultValue={initial} required maxLength={11} autoCapitalize="characters" aria-label="Sifariş nömrəsi" placeholder="KN…"
            className="rounded-2xl bg-surface p-4 font-mono text-lg font-semibold uppercase tracking-wider text-ink outline-none" />
          {error && <p role="alert" className="text-sm font-semibold text-brand-500">{error}</p>}
          <button type="submit" className={btn("accent", "lg", "w-full")}>İzlə</button>
        </form>
      </Container>
    </div>
  );
}

function EtaCard({ t, mobile }: { t: Tracking; mobile?: boolean }) {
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

function Route({ t, mobile }: { t: Tracking; mobile?: boolean }) {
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

function CourierCard({ t, mobile }: { t: Tracking; mobile?: boolean }) {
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

function Steps({ t, mobile }: { t: Tracking; mobile?: boolean }) {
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

/** Proof of delivery and the owner's rating. */
function Delivered({ t, onRated, mobile }: { t: Tracking; onRated: (t: Tracking) => void; mobile?: boolean }) {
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

const mCard = "flex flex-col gap-4 rounded-[20px] bg-card p-5 leading-[1.4]";

/** Figma frame "13 · Mobil / İzləmə" (2:20298): app header 2:20299, map 2:20300, details 2:20301. */
function TrackingMobile({ t, share, copied, onRated }: { t: Tracking; share: () => void; copied: boolean; onRated: (t: Tracking) => void }) {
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
        <BakuMap width={350} eta={t.eta ? `${t.eta.minutes} dəq` : "—"} className="max-w-full" />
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
