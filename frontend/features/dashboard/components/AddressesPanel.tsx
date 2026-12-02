"use client";
import { useEffect, useState, type FormEvent } from "react";
import clsx from "clsx";
import { btn } from "@/components/ui/Button";
import { apiGet, apiPost, apiSend, errorText } from "@/lib/api/client";
import type { Address } from "@/lib/api/types";
import type { Lang } from "@/lib/i18n";
import { Panel, pill } from "@/features/dashboard/components/Panel";

/** Saved addresses: add, rename/edit and delete. Errors go to the dashboard's shared message line. */
export function AddressesPanel({ lang, onError: setError }: { lang: Lang; onError: (message: string) => void }) {
  const [addresses, setAddresses] = useState<Address[]>([]);
  const [adding, setAdding] = useState(false);
  const [editing, setEditing] = useState<number | null>(null);

  useEffect(() => {
    apiGet<Address[]>("/addresses", { lang, revalidate: 0 }).then(setAddresses).catch((e) => setError(errorText(e, lang)));
  }, [lang, setError]);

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

  return (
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
  );
}
