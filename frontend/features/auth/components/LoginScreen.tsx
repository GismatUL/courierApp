"use client";
import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import clsx from "clsx";
import { AuthLayout, authInput } from "@/features/auth/components/AuthLayout";
import { BoxField } from "@/components/ui/BoxField";
import { btn } from "@/components/ui/Button";
import { PhoneInput } from "@/components/ui/PhoneInput";
import { isAzPhone } from "@/lib/phone";
import { afterLogin, saveSmsFlow, takeOrderNotice, type OrderNotice } from "@/features/auth/session";
import { OrderNoticeCard } from "@/features/auth/components/OrderNoticeCard";
import { apiPost, errorText } from "@/lib/api/client";
import type { AccountType } from "@/lib/api/types";
import { useI18n } from "@/lib/i18n";
import { refreshMe } from "@/features/auth/useMe";

/* Figma frame "09 · Telefonla giriş" (2:20268), workspace 2:20270 — updated in the Figma Make code layer (7:988):
   phone + password sign-in, "Şifrəni unutmusunuz?", and SMS sign-in as the fallback link. */

const TYPES = ["Fərdi", "Biznes", "Kuryer"] as const;
/** Account type for a number that signs up by SMS; couriers sign in in the courier app, not here. */
const ACCOUNT: Record<(typeof TYPES)[number], AccountType | null> = { Fərdi: "individual", Biznes: "business", Kuryer: null };
const COURIER_NOTE = "Kuryerlər kuryer tətbiqindən daxil olur. Hələ kuryer deyilsiniz? «Kuryer ol» səhifəsindən qeydiyyatdan keçin.";
/** Updated inputs: 8px label gap, blue focus border with a soft 3px ring. */
const field = "!gap-2 transition-colors focus-within:shadow-[0_0_0_3px_rgba(199,33,39,0.12)]";

export function LoginScreen() {
  const router = useRouter();
  const { lang } = useI18n();
  const [type, setType] = useState<(typeof TYPES)[number]>("Fərdi");
  const [phone, setPhone] = useState("");
  const [password, setPassword] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  const [notice, setNotice] = useState<OrderNotice | null>(null);
  useEffect(() => {
    const n = takeOrderNotice();
    if (!n) return;
    setNotice(n);
    setPhone(n.phone);
  }, []);

  const run = async (action: () => Promise<void>) => {
    setError("");
    if (ACCOUNT[type] === null) return setError(COURIER_NOTE);
    setBusy(true);
    try {
      await action();
    } catch (e) {
      setError(errorText(e, lang));
      setBusy(false);
    }
  };

  // Sends the SMS code, then the SMS screen confirms it (sign-in, or sign-up for a new number).
  const goToSms = () => {
    if (!phone.trim()) return setError("Əvvəlcə telefon nömrənizi yazın.");
    if (!isAzPhone(phone)) return setError("Nömrəni tam yazın: +994 50 123 45 67");
    run(async () => {
      const sent = await apiPost<{ resend_after: number }>("/auth/otp", { phone }, lang);
      saveSmsFlow({ flow: "login", phone, type: ACCOUNT[type] ?? undefined, resendAfter: sent.resend_after });
      router.push("/login/verify");
    });
  };

  return (
    <AuthLayout>
      {notice && <OrderNoticeCard notice={notice} />}
      <form
        className="contents"
        onSubmit={(e) => {
          e.preventDefault();
          run(async () => {
            await apiPost("/auth/login", { phone, password }, lang);
            refreshMe();
            router.push(afterLogin());
          });
        }}
      >
        <h2 className="text-[34px] font-bold text-ink">Xoş gəlmisiniz.</h2>
        <p className="text-base text-muted">Telefon nömrəniz və şifrənizlə təhlükəsiz daxil olun.</p>
        <div className="flex gap-2" role="radiogroup" aria-label="Hesab növü">
          {TYPES.map((t) => (
            <button
              key={t}
              type="button"
              role="radio"
              aria-checked={type === t}
              onClick={() => setType(t)}
              className={clsx("w-[160px] min-w-0 rounded-3xl p-3 text-center text-sm font-semibold", type === t ? "bg-brand-surface text-link" : "bg-surface text-ink")}
            >
              {t}
            </button>
          ))}
        </div>
        <BoxField label="Telefon nömrəsi" normalCase className={field}>
          <PhoneInput className={authInput} required value={phone} onChange={setPhone} />
        </BoxField>
        <BoxField label="Şifrə" normalCase className={field}>
          <input
            className="w-full bg-transparent text-[15px] font-semibold text-ink outline-none"
            required
            type="password"
            autoComplete="current-password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            placeholder="Şifrənizi daxil edin"
          />
        </BoxField>
        <div className="-mt-3 flex justify-end">
          <button type="button" onClick={goToSms} className="text-[13px] font-medium text-link hover:underline">Şifrəni unutmusunuz?</button>
        </div>
        <button type="submit" disabled={busy} aria-busy={busy} className={btn("accent", "lg", "w-full whitespace-pre")}>{"Hesaba daxil ol  →"}</button>
        {error && <p role="alert" className="-mt-2 text-sm font-semibold text-brand-500">{error}</p>}
        <p className="text-[13px] text-muted">Davam etməklə <Link href="/terms" className="text-link hover:underline">istifadə şərtləri</Link> və <Link href="/privacy" className="text-link hover:underline">məxfilik siyasəti</Link> ilə razılaşırsınız.</p>
        <button type="button" onClick={goToSms} className="text-left text-sm font-medium text-link hover:underline">
          Şifrə ilə daxil ola bilmirsiniz? SMS kodu ilə daxil olun →
        </button>
        <p className="text-sm text-muted">
          Hesabınız yoxdur? <Link href="/register" className="font-semibold text-link hover:underline">Qeydiyyatdan keçin</Link>
        </p>
      </form>
    </AuthLayout>
  );
}
