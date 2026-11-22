"use client";
import { useEffect, useState, type FormEvent } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import clsx from "clsx";
import { StatusBadge, btn, type StatusTone, Chevron, SelectChevron } from "@/components/ui";
import { ApiError, apiDownload, apiGet, apiGetPage, apiPost, apiSend, errorText, payOrder, type Ability, type Address, type Client, type Notifications, type Order, type OrderStats, type OrderStatus, type Page } from "@/lib/api";
import { azn } from "@/lib/pricing";
import { useI18n, type Lang } from "@/lib/i18n";
import { Panel, pill } from "./Panel";
import { ProfilePanel } from "./ProfilePanel";
import { ApiKeysPanel, InvoicesList, TeamPanel } from "./BusinessPanels";
import { WalletPanel, useWallet } from "./WalletPanel";
import { draftFromOrder, saveDraft } from "@/lib/orderDraft";

/* Figma frame "04 · Müştəri kabineti" (2:20239): own app layout, no site header/footer. */

/** Sections follow the signed-in person's abilities (team role); API keys and team exist only for business admins. */
function nav(can: (a: Ability) => boolean): [string, string][] {
  const items: [string, string, boolean][] = [
    ["◈  Sifarişlər", "#orders", true],
    ["＋  Yeni sifariş", "/order", can("orders.write")],
    ["⌖  Ünvanlar", "#addresses", can("addresses")],
    ["₼  Balans və hesablar", "#balance", can("wallet.read") || can("invoices")],
    ["{ }  API açarları", "#api", can("api_keys")],
    ["♧  Komanda", "#team", can("team")],
    ["☺  Profil", "#profile", true],
    ["⚙  Bildirişlər", "#notifications", true],
  ];
  return items.filter(([, , show]) => show).map(([label, href]) => [label, href]);
}

/** API statuses → the design's four badge colours. */
const TONE: Record<OrderStatus, StatusTone> = { searching: "searching", assigned: "onway", picked_up: "onway", delivered: "delivered", cancelled: "cancelled" };
const STATUS_FILTER: [OrderStatus, string][] = [
  ["searching", "Kuryer axtarılır"], ["assigned", "Kuryer təyin edildi"], ["picked_up", "Yoldadır"], ["delivered", "Çatdırılıb"], ["cancelled", "Ləğv edilib"],
];
const PER_PAGE = 10;

/** "Bu gün, 14:00" / "Dünən, 17:24" / "21.11.2026, 09:00" in Baku time. */
function when(iso: string): string {
  const fmt = (d: Date, o: Intl.DateTimeFormatOptions) => new Intl.DateTimeFormat("az-AZ", { timeZone: "Asia/Baku", ...o }).format(d);
  const d = new Date(iso);
  const day = (x: Date) => fmt(x, { year: "numeric", month: "2-digit", day: "2-digit" });
  const time = fmt(d, { hour: "2-digit", minute: "2-digit", hour12: false });
  if (day(d) === day(new Date())) return `Bu gün, ${time}`;
  if (day(d) === day(new Date(Date.now() - 86_400_000))) return `Dünən, ${time}`;
  return `${day(d)}, ${time}`;
}
const short = (address: string | undefined) => (address ?? "").split(",")[0];
const COLS = ["Sifariş", "Marşrut", "Tarix", "Status", "Məbləğ", "Əməliyyat"];
const GRID = "grid grid-cols-[130fr_316fr_150fr_140fr_130fr_142fr] gap-4";


export default function DashboardPage() {
  const router = useRouter();
  const { lang, setLang } = useI18n();
  const [query, setQuery] = useState("");
  const [status, setStatus] = useState<"all" | OrderStatus>("all");
  const [period, setPeriod] = useState<"month" | "week" | "today">("month");
  const [page, setPage] = useState(1);
  const [orders, setOrders] = useState<Page<Order> | null>(null);
  const [stats, setStats] = useState<OrderStats | null>(null);
  const [reload, setReload] = useState(0);
  const [me, setMe] = useState<Client | null>(null);
  const [notify, setNotify] = useState<Notifications>({ sms: true, email: true, promo: false });
  const [addresses, setAddresses] = useState<Address[]>([]);
  const [adding, setAdding] = useState(false);
  const [editing, setEditing] = useState<number | null>(null);
  const [exporting, setExporting] = useState(false);
  const [error, setError] = useState("");

  // Signed-in account (API session cookie); signed out → login.
  useEffect(() => {
    apiGet<Client>("/me", { lang })
      .then((c) => {
        setMe(c);
        setNotify(c.notifications);
        if (c.abilities.includes("addresses")) return apiGet<Address[]>("/addresses", { lang, revalidate: 0 }).then(setAddresses);
      })
      .catch((e) => (e instanceof ApiError && e.status === 401 ? router.replace("/login") : setError(errorText(e, lang))));
  }, [lang, router]);

  const toggleNotify = async (k: keyof Notifications) => {
    const next = { ...notify, [k]: !notify[k] };
    setNotify(next);
    try {
      await apiSend("PUT", "/me/notifications", next, lang);
    } catch (e) {
      setNotify(notify);
      setError(errorText(e, lang));
    }
  };
  const addAddress = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    try {
      const a = await apiPost<Address>("/addresses", { label: f.get("label") || null, address: f.get("address") }, lang);
      setAddresses((list) => [a, ...list]);
      setAdding(false);
      setError("");
    } catch (err) {
      setError(errorText(err, lang));
    }
  };
  // PUT replaces the whole address, so the fields this form does not show are sent back unchanged.
  const saveAddress = async (e: FormEvent<HTMLFormElement>, a: Address) => {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    const { id, ...rest } = a;
    try {
      const saved = await apiSend<Address>("PUT", `/addresses/${id}`, { ...rest, label: f.get("label") || null, address: f.get("address") }, lang);
      setAddresses((list) => list.map((x) => (x.id === id ? saved : x)));
      setEditing(null);
      setError("");
    } catch (err) {
      setError(errorText(err, lang));
    }
  };
  const removeAddress = async (id: number) => {
    try {
      await apiSend("DELETE", `/addresses/${id}`, undefined, lang);
      setAddresses((list) => list.filter((a) => a.id !== id));
    } catch (e) {
      setError(errorText(e, lang));
    }
  };
  const logout = async () => {
    await apiPost("/auth/logout", {}, lang).catch(() => {});
    router.replace("/login");
  };

  const display = me?.name ?? me?.phone ?? "";
  const business = me?.type === "business";
  const can = (a: Ability) => !!me?.abilities.includes(a);
  const wallet = useWallet(lang, can("wallet.read"));
  const pay = (trackingId: string) => payOrder(trackingId, lang).catch((e) => setError(errorText(e, lang)));

  // Orders of the signed-in client (GET /orders, filtered on the server; search waits 300 ms after typing).
  const filters = () => {
    const params = new URLSearchParams({ period });
    if (status !== "all") params.set("status", status);
    if (query.trim()) params.set("search", query.trim());
    return params;
  };
  useEffect(() => {
    if (!me) return;
    const params = filters();
    params.set("page", String(page));
    params.set("per_page", String(PER_PAGE));
    const timer = setTimeout(() => {
      apiGetPage<Order>(`/orders?${params}`, lang).then(setOrders).catch((e) => setError(errorText(e, lang)));
      apiGet<OrderStats>("/orders/stats", { lang }).then(setStats).catch(() => {});
    }, query ? 300 : 0);
    return () => clearTimeout(timer);
  }, [me, period, status, query, page, reload, lang]);
  useEffect(() => setPage(1), [period, status, query]);

  const cancelOrder = async (trackingId: string) => {
    if (!window.confirm(`#${trackingId} sifarişi ləğv edilsin?`)) return;
    try {
      await apiPost(`/orders/${trackingId}/cancel`, {}, lang);
      setReload((n) => n + 1);
    } catch (e) {
      setError(errorText(e, lang));
    }
  };
  // The list as filtered on screen, all pages, as a CSV file for Excel.
  const exportOrders = async () => {
    setExporting(true);
    try {
      await apiDownload(`/orders/export?${filters()}`, `sifarisler-${new Date().toISOString().slice(0, 10)}.csv`, lang);
    } catch (e) {
      setError(errorText(e, lang));
    } finally {
      setExporting(false);
    }
  };
  const repeatOrder = (o: Order) => {
    saveDraft(draftFromOrder(o));
    router.push("/order");
  };
  const rows = orders?.data ?? [];
  const meta = orders?.meta;

  return (
    <div className="mx-auto flex min-h-screen max-w-page flex-col gap-6 p-4 leading-[1.4] lg:flex-row lg:items-start lg:p-6">
      {/* Dashboard navigation 2:21558 */}
      <nav className="flex shrink-0 flex-col gap-5 rounded-3xl bg-night p-6 lg:sticky lg:top-6 lg:h-[calc(100vh-48px)] lg:w-[232px]">
        <Link href="/" className="text-[26px] font-bold text-white">Kuryer.net↗</Link>
        <p className="text-[11px] font-semibold text-[#98B2D4]">{me?.type === "individual" ? "ŞƏXSİ KABİNET" : "BİZNES KABİNETİ"}</p>
        {nav(can).map(([label, href], i) => (
          <Link key={href} href={href} className={clsx("whitespace-pre rounded-xl p-3 text-[15px] font-medium text-white", i === 0 ? "bg-brand-500" : "hover:bg-card/10")}>
            {label}
          </Link>
        ))}
        <p className="text-[13px] text-[#B9C5D7]">09:00–19:00 dəstək<br /><a href="tel:+994124000000">(+994 12) 400 00 00</a></p>
      </nav>

      {/* Dashboard body 2:21576 */}
      <main className="flex min-w-0 flex-1 flex-col gap-6">
        <div className="flex flex-col gap-4 md:flex-row md:items-start">
          <p className="whitespace-pre text-lg font-semibold text-ink md:w-[660px] md:shrink-0">{`${display}  `}<Chevron className="align-middle" /></p>
          <p className="whitespace-pre text-sm font-medium text-ink">
            {(["az", "ru", "en"] as Lang[]).map((l, i) => (
              <span key={l}>{i > 0 && " / "}<button type="button" onClick={() => setLang(l)} className={clsx("uppercase", lang === l && "underline underline-offset-4")}>{l}</button></span>
            ))}
            {`       ♧       ${me?.phone ?? ""}       `}
            <button type="button" onClick={logout} className="text-link hover:underline">Çıxış</button>
          </p>
        </div>
        {error && <p role="alert" className="text-sm font-semibold text-brand-500">{error}</p>}
        <div className="flex flex-col gap-4 md:flex-row md:items-start">
          <div className="flex flex-col gap-4 md:w-[820px] md:shrink-0">
            <h1 className="text-[30px] font-bold text-ink md:text-[36px]">Sifarişləriniz, bir yerdə.</h1>
            <p className="text-[15px] text-muted">
              {me?.name ? `Salam, ${me.name.split(" ")[0]}.` : "Salam!"}
              {me?.business && ` ${me.business.name ?? "Biznes hesabı"} komandasındasınız.`}
            </p>
          </div>
          {can("orders.write") && <Link href="/order" className={btn("accent", "lg", "w-full whitespace-pre md:w-[300px] md:self-start")}>{"+  Yeni sifariş"}</Link>}
        </div>

        {/* Metrics 2:21588 */}
        <div className="grid gap-4 md:grid-cols-3 md:items-start">
          {[
            ["Bu gün", String(stats?.today ?? "—"), stats ? `${stats.today_delivered} çatdırılıb · ${stats.today_open} aktiv` : " "],
            ["Bu ay", String(stats?.month ?? "—"), "sifariş"],
            [business ? "Şirkət balansı" : "Balans", wallet ? azn(parseFloat(wallet.balance)) : "—", can("wallet.write") ? "Balansı artır  ↗" : " "],
          ].map(([t, v, d]) => (
            <div key={t} className="flex flex-col gap-5 rounded-3xl bg-card p-6">
              <p className="text-sm font-medium text-muted">{t}</p>
              <p className="text-[34px] font-bold text-ink">{v}</p>
              <p className="whitespace-pre text-[13px] font-medium text-link">{d.startsWith("Balansı artır") ? <a href="#balance" className="hover:underline">{d}</a> : d}</p>
            </div>
          ))}
        </div>

        {/* Orders table 2:21601 */}
        <section id="orders" className="flex scroll-mt-6 flex-col gap-5 overflow-x-auto rounded-3xl bg-card p-6">
          <h2 className="text-2xl font-bold text-ink">Son sifarişlər</h2>
          <div className="grid gap-3 md:grid-cols-[380fr_220fr_250fr_202fr]">
            <label className={clsx(pill, "flex whitespace-pre")}>
              {"⌕  "}<input value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Nömrə və ya ünvan axtar" aria-label="Axtar" className="flex-1 bg-transparent outline-none placeholder:text-ink" />
            </label>
            <SelectChevron inset="right-3">
              <select className={clsx(pill, "w-full appearance-none pr-8")} aria-label="Dövr" value={period} onChange={(e) => setPeriod(e.target.value as typeof period)}>
                <option value="month">Bu ay</option><option value="week">Bu həftə</option><option value="today">Bu gün</option>
              </select>
            </SelectChevron>
            <SelectChevron inset="right-3">
              <select className={clsx(pill, "w-full appearance-none pr-8")} aria-label="Status" value={status} onChange={(e) => setStatus(e.target.value as typeof status)}>
                <option value="all">Bütün statuslar</option>
                {STATUS_FILTER.map(([s, label]) => <option key={s} value={s}>{label}</option>)}
              </select>
            </SelectChevron>
            <button type="button" onClick={exportOrders} disabled={exporting || !meta?.total} className={clsx(pill, "whitespace-pre text-left disabled:opacity-50")}>{exporting ? "Hazırlanır…" : "İxrac et  ↓"}</button>
          </div>
          <div role="table" className="min-w-[760px]">
            <div role="row" className={clsx(GRID, "pb-5 text-xs font-semibold text-muted")}>
              {COLS.map((c) => <span key={c} role="columnheader">{c}</span>)}
            </div>
            <div className="flex flex-col gap-5">
              {rows.map((o) => (
                <div role="row" key={o.tracking_id} className={clsx(GRID, "items-start py-3 text-[13px] text-ink")}>
                  <Link role="cell" href={`/tracking?id=${o.tracking_id}`} className="font-semibold hover:text-link hover:underline">#{o.tracking_id}</Link>
                  <span role="cell">{`${short(o.stops[0]?.address)} → ${short(o.stops[o.stops.length - 1]?.address)}`}</span>
                  <span role="cell">{when(o.created_at)}</span>
                  <span role="cell"><StatusBadge tone={TONE[o.status.code]} className="w-full">{o.status.label}</StatusBadge></span>
                  <span role="cell" className="font-semibold">{azn(parseFloat(o.total))}</span>
                  {!can("orders.write") ? (
                    <Link role="cell" href={`/tracking?id=${o.tracking_id}`} className="whitespace-pre text-link">{"İzlə  ↗"}</Link>
                  ) : o.can_pay ? (
                    <span role="cell" className="flex flex-col items-start gap-1">
                      <button type="button" onClick={() => pay(o.tracking_id)} className="whitespace-pre font-semibold text-brand-500">{"Ödə  ₼"}</button>
                      <button type="button" onClick={() => cancelOrder(o.tracking_id)} className="whitespace-pre text-link">{"Ləğv et  ✕"}</button>
                    </span>
                  ) : o.can_cancel ? (
                    <button role="cell" type="button" onClick={() => cancelOrder(o.tracking_id)} className="whitespace-pre text-left text-link">{"Ləğv et  ✕"}</button>
                  ) : (
                    <button role="cell" type="button" onClick={() => repeatOrder(o)} className="whitespace-pre text-left text-link">{"Təkrarla  ↻"}</button>
                  )}
                </div>
              ))}
              {orders && rows.length === 0 && <p className="py-3 text-[13px] text-muted">Heç nə tapılmadı.</p>}
            </div>
          </div>
          {meta && meta.total > 0 && (
            <p className="flex items-center gap-6 whitespace-pre text-[13px] font-medium text-muted">
              <span className="flex-1">{`${(meta.page - 1) * meta.per_page + 1}–${Math.min(meta.page * meta.per_page, meta.total)} / ${meta.total} sifariş`}</span>
              <button type="button" disabled={meta.page <= 1} onClick={() => setPage((p) => p - 1)} aria-label="Əvvəlki səhifə" className="disabled:opacity-40">←</button>
              <span>{`${meta.page} / ${meta.last_page}`}</span>
              <button type="button" disabled={meta.page >= meta.last_page} onClick={() => setPage((p) => p + 1)} aria-label="Növbəti səhifə" className="disabled:opacity-40">→</button>
            </p>
          )}
        </section>

        <div className="grid items-start gap-6 md:grid-cols-2">
          {can("addresses") && (
          <Panel id="addresses" title="Saxlanmış ünvanlar">
            {addresses.map((a) =>
              editing === a.id ? (
                <form key={a.id} onSubmit={(e) => saveAddress(e, a)} className="flex flex-col gap-3">
                  <input name="label" maxLength={50} defaultValue={a.label ?? ""} placeholder="Ad (məs. Ev, Ofis)" aria-label="Ünvanın adı" className={clsx(pill, "w-full")} />
                  <input name="address" required maxLength={500} defaultValue={a.address} placeholder="Ünvan" aria-label="Ünvan" className={clsx(pill, "w-full")} />
                  <div className="flex gap-3">
                    <button type="submit" className={btn("accent", "md", "flex-1")}>Yadda saxla</button>
                    <button type="button" onClick={() => setEditing(null)} className={btn("soft", "md", "flex-1")}>İmtina</button>
                  </div>
                </form>
              ) : (
                <p key={a.id} className="flex items-start justify-between gap-3 whitespace-pre-wrap text-sm font-medium text-ink">
                  <span className="flex-1">{`⌖  ${a.label ? `${a.label} · ` : ""}${a.address}`}</span>
                  <button type="button" onClick={() => setEditing(a.id)} aria-label={`${a.address} ünvanını düzəlt`} className="shrink-0 text-muted hover:text-link">✎</button>
                  <button type="button" onClick={() => removeAddress(a.id)} aria-label={`${a.address} ünvanını sil`} className="shrink-0 text-muted hover:text-brand-500">✕</button>
                </p>
              ),
            )}
            {addresses.length === 0 && !adding && <p className="text-sm text-muted">Hələ saxlanmış ünvan yoxdur.</p>}
            {adding ? (
              <form onSubmit={addAddress} className="flex flex-col gap-3">
                <input name="label" maxLength={50} placeholder="Ad (məs. Ev, Ofis)" aria-label="Ünvanın adı" className={clsx(pill, "w-full")} />
                <input name="address" required maxLength={500} placeholder="Ünvan" aria-label="Ünvan" className={clsx(pill, "w-full")} />
                <div className="flex gap-3">
                  <button type="submit" className={btn("accent", "md", "flex-1")}>Yadda saxla</button>
                  <button type="button" onClick={() => setAdding(false)} className={btn("soft", "md", "flex-1")}>İmtina</button>
                </div>
              </form>
            ) : (
              <button type="button" onClick={() => setAdding(true)} className="text-left text-sm font-semibold text-link">+ Yeni ünvan əlavə et</button>
            )}
          </Panel>
          )}
          {(can("wallet.read") || can("invoices")) && (
            <WalletPanel lang={lang} wallet={wallet} canTopUp={can("wallet.write")} title={can("invoices") ? "Balans və hesab-fakturalar" : "Balans"}>
              {can("invoices") && <InvoicesList lang={lang} />}
            </WalletPanel>
          )}
        </div>
        {(can("api_keys") || can("team")) && me && (
          <div className="grid items-start gap-6 md:grid-cols-2">
            {can("api_keys") && <ApiKeysPanel lang={lang} />}
            {can("team") && <TeamPanel lang={lang} meId={me.id} />}
          </div>
        )}
        {me && <ProfilePanel me={me} lang={lang} onSaved={setMe} />}
        <Panel id="notifications" title="Bildiriş parametrləri">
          <div className="grid gap-6 md:grid-cols-3 md:items-start">
            {([["sms", "Sifariş statusları · SMS"], ["email", "Hesab-fakturalar · E-poçt"], ["promo", "Kampaniya xəbərləri"]] as const).map(([k, l]) => (
              <label key={k} className="flex cursor-pointer items-center gap-2 text-sm font-medium text-ink">
                <input type="checkbox" checked={notify[k]} onChange={() => toggleNotify(k)} className="h-3.5 w-3.5 accent-muted" />
                {l}
              </label>
            ))}
          </div>
        </Panel>
      </main>
    </div>
  );
}
