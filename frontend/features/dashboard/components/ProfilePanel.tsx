"use client";
import { useState, type FormEvent } from "react";
import clsx from "clsx";
import { btn } from "@/components/ui/Button";
import { apiSend, errorText } from "@/lib/api/client";
import type { Client } from "@/lib/api/types";
import type { Lang } from "@/lib/i18n";
import { Panel, pill } from "@/features/dashboard/components/Panel";

type Status = { ok?: string; error?: string };

/** Name, email (PATCH /me) and password (PUT /me/password). Not in the Figma frame; styled like the other panels. */
export function ProfilePanel({ me, lang, onSaved }: { me: Client; lang: Lang; onSaved: (c: Client) => void }) {
  const [profile, setProfile] = useState<Status>({});
  const [password, setPassword] = useState<Status>({});
  const [busy, setBusy] = useState<"" | "profile" | "password">("");

  const saveProfile = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    setBusy("profile");
    try {
      const c = await apiSend<Client>("PATCH", "/me", { name: String(f.get("name")).trim(), email: String(f.get("email")).trim() || null }, lang);
      onSaved(c);
      setProfile({ ok: "Məlumatlar yadda saxlanıldı." });
    } catch (err) {
      setProfile({ error: errorText(err, lang) });
    } finally {
      setBusy("");
    }
  };

  const savePassword = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const form = e.currentTarget;
    const f = new FormData(form);
    const current = String(f.get("current_password") ?? "");
    setBusy("password");
    try {
      const c = await apiSend<Client>("PUT", "/me/password", {
        ...(current ? { current_password: current } : {}),
        password: f.get("password"),
        password_confirmation: f.get("password_confirmation"),
      }, lang);
      onSaved(c);
      form.reset();
      setPassword({ ok: me.has_password ? "Şifrə dəyişdirildi. Digər cihazlarda hesabdan çıxış edildi." : "Şifrə təyin edildi. İndi nömrə və şifrə ilə daxil ola bilərsiniz." });
    } catch (err) {
      setPassword({ error: errorText(err, lang) });
    } finally {
      setBusy("");
    }
  };

  return (
    <Panel id="profile" title="Profil">
      <div className="grid items-start gap-6 md:grid-cols-2">
        <form onSubmit={saveProfile} className="flex flex-col gap-3">
          <label className="flex flex-col gap-1 text-xs font-semibold text-muted">
            Ad, soyad
            <input name="name" required maxLength={100} defaultValue={me.name ?? ""} autoComplete="name" className={clsx(pill, "w-full")} />
          </label>
          <label className="flex flex-col gap-1 text-xs font-semibold text-muted">
            E-poçt
            <input name="email" type="email" maxLength={255} defaultValue={me.email ?? ""} autoComplete="email" className={clsx(pill, "w-full")} />
          </label>
          <p className="text-xs text-muted">Telefon: {me.phone}</p>
          <Result status={profile} />
          <button type="submit" disabled={busy !== ""} className={btn("soft", "md")}>Yadda saxla</button>
        </form>

        <form onSubmit={savePassword} className="flex flex-col gap-3 border-t border-line pt-5 md:border-l md:border-t-0 md:pl-6 md:pt-0">
          <h3 className="text-[15px] font-semibold text-ink">{me.has_password ? "Şifrəni dəyiş" : "Şifrə təyin et"}</h3>
          {!me.has_password && <p className="text-xs text-muted">Şifrə ilə SMS kodu gözləmədən daxil olacaqsınız.</p>}
          {me.has_password && (
            <label className="flex flex-col gap-1 text-xs font-semibold text-muted">
              Cari şifrə
              <input name="current_password" type="password" autoComplete="current-password" className={clsx(pill, "w-full")} />
              <span className="font-normal">SMS ilə yenicə daxil olmusunuzsa, boş saxlaya bilərsiniz.</span>
            </label>
          )}
          <label className="flex flex-col gap-1 text-xs font-semibold text-muted">
            Yeni şifrə
            <input name="password" type="password" required minLength={8} autoComplete="new-password" className={clsx(pill, "w-full")} />
            <span className="font-normal">Ən azı 8 simvol, hərf və rəqəm.</span>
          </label>
          <label className="flex flex-col gap-1 text-xs font-semibold text-muted">
            Yeni şifrə (təkrar)
            <input name="password_confirmation" type="password" required minLength={8} autoComplete="new-password" className={clsx(pill, "w-full")} />
          </label>
          <Result status={password} />
          <button type="submit" disabled={busy !== ""} className={btn("soft", "md")}>{me.has_password ? "Şifrəni dəyiş" : "Şifrə təyin et"}</button>
        </form>
      </div>
    </Panel>
  );
}

function Result({ status }: { status: Status }) {
  if (status.error) return <p role="alert" className="text-sm font-semibold text-brand-500">{status.error}</p>;
  if (status.ok) return <p role="status" className="text-sm font-semibold text-link">{status.ok}</p>;
  return null;
}
