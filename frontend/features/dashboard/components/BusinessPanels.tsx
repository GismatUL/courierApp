"use client";
import { useEffect, useState, type FormEvent } from "react";
import Link from "next/link";
import clsx from "clsx";
import { btn } from "@/components/ui/Button";
import { PhoneInput } from "@/components/ui/PhoneInput";
import { API_URL, apiGet, apiGetPage, apiPost, apiSend, errorText } from "@/lib/api/client";
import type { ApiKey, InvoiceSummary, TeamMember, TeamRole } from "@/lib/api/types";
import { azn } from "@/lib/format";
import type { Lang } from "@/lib/i18n";
import { Panel, pill } from "@/features/dashboard/components/Panel";

const ROLES: [TeamRole, string, string][] = [
  ["admin", "Administrator", "hər şey, komanda və API açarları daxil"],
  ["operator", "Operator", "sifarişlər və ünvanlar"],
  ["finance", "Maliyyə", "sifarişlərə baxış, hesab-fakturalar, balans"],
];
const date = (iso: string | null) =>
  iso ? new Intl.DateTimeFormat("az-AZ", { timeZone: "Asia/Baku", day: "2-digit", month: "2-digit", year: "numeric", hour: "2-digit", minute: "2-digit", hour12: false }).format(new Date(iso)) : "—";
const MONTHS = ["Yanvar", "Fevral", "Mart", "Aprel", "May", "İyun", "İyul", "Avqust", "Sentyabr", "Oktyabr", "Noyabr", "Dekabr"];
export const monthName = (period: string) => {
  const [y, m] = period.split("-").map(Number);
  return `${MONTHS[m - 1]} ${y}`;
};

/** API keys of the business (Sanctum tokens). The full key is shown once, right after it is created. */
export function ApiKeysPanel({ lang }: { lang: Lang }) {
  const [keys, setKeys] = useState<ApiKey[]>([]);
  const [fresh, setFresh] = useState<ApiKey | null>(null);
  const [error, setError] = useState("");
  const [copied, setCopied] = useState(false);

  useEffect(() => {
    apiGet<ApiKey[]>("/api-keys", { lang, revalidate: 0 }).then(setKeys).catch((e) => setError(errorText(e, lang)));
  }, [lang]);

  const create = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const form = e.currentTarget;
    try {
      const key = await apiPost<ApiKey>("/api-keys", { name: new FormData(form).get("name") }, lang);
      setFresh(key);
      setKeys((list) => [{ ...key, token: undefined }, ...list]);
      form.reset();
      setError("");
    } catch (err) {
      setError(errorText(err, lang));
    }
  };
  const revoke = async (k: ApiKey) => {
    if (!window.confirm(`«${k.name}» açarı ləğv edilsin? Bu açarla işləyən inteqrasiya dayanacaq.`)) return;
    try {
      await apiSend("DELETE", `/api-keys/${k.id}`, undefined, lang);
      setKeys((list) => list.filter((x) => x.id !== k.id));
      if (fresh?.id === k.id) setFresh(null);
    } catch (err) {
      setError(errorText(err, lang));
    }
  };
  const copy = async () => {
    try {
      await navigator.clipboard.writeText(fresh?.token ?? "");
      setCopied(true);
      setTimeout(() => setCopied(false), 2000);
    } catch {}
  };

  return (
    <Panel id="api" title="API açarları">
      {fresh?.token && (
        <div className="flex flex-col gap-2 rounded-2xl bg-brand-surface p-4">
          <p className="text-sm font-semibold text-ink">Yeni açar — yalnız indi göstərilir, saxlayın:</p>
          <code className="break-all rounded-xl bg-card p-3 text-[13px] text-ink">{fresh.token}</code>
          <button type="button" onClick={copy} className="self-start text-sm font-semibold text-link">{copied ? "Kopyalandı ✓" : "Kopyala"}</button>
        </div>
      )}
      {keys.map((k) => (
        <div key={k.id} className="flex items-start justify-between gap-3">
          <p className="text-[15px] font-medium text-ink">
            {k.name}<br />
            <span className="text-[13px] font-normal text-muted">{`${k.hint} · son istifadə: ${k.last_used_at ? date(k.last_used_at) : "hələ yox"}`}</span>
          </p>
          <button type="button" onClick={() => revoke(k)} className="shrink-0 text-sm font-semibold text-muted hover:text-brand-500">Ləğv et</button>
        </div>
      ))}
      {keys.length === 0 && <p className="text-sm text-muted">Hələ açar yoxdur.</p>}
      <form onSubmit={create} className="flex gap-3">
        <input name="name" required maxLength={60} placeholder="Açarın adı (məs. Onlayn mağaza)" aria-label="Açarın adı" className={clsx(pill, "min-w-0 flex-1")} />
        <button type="submit" className={btn("soft", "md", "whitespace-pre")}>{"+  Yarat"}</button>
      </form>
      <p className="text-[13px] text-muted">
        {"Sorğuda: "}<code>Authorization: Bearer &lt;açar&gt;</code>{`. Sifariş yaratmaq: POST ${API_URL}/orders, siyahı: GET /orders, izləmə: GET /track/{nömrə}.`}
      </p>
      {error && <p role="alert" className="text-sm font-semibold text-brand-500">{error}</p>}
    </Panel>
  );
}

/** Members of the business: they sign in with their own phone (SMS or password) and act for the business. */
export function TeamPanel({ lang, meId }: { lang: Lang; meId: number }) {
  const [members, setMembers] = useState<TeamMember[]>([]);
  const [adding, setAdding] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    apiGet<TeamMember[]>("/team", { lang, revalidate: 0 }).then(setMembers).catch((e) => setError(errorText(e, lang)));
  }, [lang]);

  const add = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    try {
      const m = await apiPost<TeamMember>("/team", { phone: f.get("phone"), name: f.get("name") || null, role: f.get("role") }, lang);
      setMembers((list) => [...list, m]);
      setAdding(false);
      setError("");
    } catch (err) {
      setError(errorText(err, lang));
    }
  };
  const changeRole = async (m: TeamMember, role: TeamRole) => {
    try {
      const saved = await apiSend<TeamMember>("PATCH", `/team/${m.id}`, { role }, lang);
      setMembers((list) => list.map((x) => (x.id === m.id ? saved : x)));
    } catch (err) {
      setError(errorText(err, lang));
    }
  };
  const remove = async (m: TeamMember) => {
    if (!window.confirm(`${m.name ?? m.phone} komandadan çıxarılsın?`)) return;
    try {
      await apiSend("DELETE", `/team/${m.id}`, undefined, lang);
      setMembers((list) => list.filter((x) => x.id !== m.id));
    } catch (err) {
      setError(errorText(err, lang));
    }
  };

  return (
    <Panel id="team" title="Komanda üzvləri">
      {members.map((m) => (
        <div key={m.id} className="flex flex-wrap items-center justify-between gap-2">
          <p className="text-sm font-medium text-ink">
            {m.name ?? m.phone}{m.id === meId ? " (siz)" : ""}<br />
            <span className="text-[13px] font-normal text-muted">{m.phone}{m.is_owner ? " · hesabın sahibi" : ""}</span>
          </p>
          {m.is_owner ? (
            <span className="text-[13px] font-semibold text-muted">{m.role_label}</span>
          ) : (
            <span className="flex items-center gap-3">
              <select value={m.role} onChange={(e) => changeRole(m, e.target.value as TeamRole)} aria-label="Rol" className={clsx(pill, "py-2")}>
                {ROLES.map(([r, label]) => <option key={r} value={r}>{label}</option>)}
              </select>
              <button type="button" onClick={() => remove(m)} aria-label={`${m.name ?? m.phone} komandadan çıxar`} className="text-muted hover:text-brand-500">✕</button>
            </span>
          )}
        </div>
      ))}
      {adding ? (
        <form onSubmit={add} className="flex flex-col gap-3">
          <PhoneInput name="phone" required autoComplete="off" aria-label="Telefon" className={clsx(pill, "w-full")} />
          <input name="name" maxLength={100} placeholder="Ad, soyad" aria-label="Ad, soyad" className={clsx(pill, "w-full")} />
          <select name="role" defaultValue="operator" aria-label="Rol" className={clsx(pill, "w-full")}>
            {ROLES.map(([r, label, hint]) => <option key={r} value={r}>{`${label} — ${hint}`}</option>)}
          </select>
          <p className="text-[13px] text-muted">Üzvə SMS göndəriləcək; o, öz nömrəsi ilə daxil olacaq.</p>
          <div className="flex gap-3">
            <button type="submit" className={btn("accent", "md", "flex-1")}>Dəvət et</button>
            <button type="button" onClick={() => setAdding(false)} className={btn("soft", "md", "flex-1")}>İmtina</button>
          </div>
        </form>
      ) : (
        <button type="button" onClick={() => setAdding(true)} className={btn("soft", "lg", "w-full whitespace-pre")}>{"+  Üzv dəvət et"}</button>
      )}
      {error && <p role="alert" className="text-sm font-semibold text-brand-500">{error}</p>}
    </Panel>
  );
}

/** Monthly statements of the business (issued on the 1st for the previous month). */
export function InvoicesList({ lang }: { lang: Lang }) {
  const [invoices, setInvoices] = useState<InvoiceSummary[] | null>(null);
  useEffect(() => {
    apiGetPage<InvoiceSummary>("/invoices", lang).then((p) => setInvoices(p.data)).catch(() => setInvoices([]));
  }, [lang]);
  if (!invoices) return null;
  if (invoices.length === 0) return <p className="text-sm text-muted">Hesab-fakturalar hər ayın 1-də əvvəlki ay üçün yaradılır. Hələ yoxdur.</p>;
  return (
    <ul className="flex flex-col gap-3">
      {invoices.map((i) => (
        <li key={i.number} className="flex items-center justify-between gap-3 text-sm">
          <span className="text-ink">{`${i.number} · ${monthName(i.period)} · ${i.orders_count} sifariş`}</span>
          <Link href={`/dashboard/invoices/${i.number}`} className="whitespace-pre font-semibold text-link">{`${azn(parseFloat(i.total))}  ↗`}</Link>
        </li>
      ))}
    </ul>
  );
}
