"use client";
import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import clsx from "clsx";
import { AuthLayout, authInput } from "@/features/auth/components/AuthLayout";
import { BoxField } from "@/components/ui/BoxField";
import { btn } from "@/components/ui/Button";
import { apiPost, errorText } from "@/lib/api/client";
import { saveSmsFlow } from "@/features/auth/session";
import type { AccountType } from "@/lib/api/types";
import { useI18n } from "@/lib/i18n";

/* Sign-up (dostavista.ru "Стать клиентом"): the account is created on /login/verify when the SMS code is
   confirmed (POST /auth/otp/verify with the chosen type), the same flow as SMS sign-in on /login. */

const TYPES: { type: AccountType; label: string; note: string }[] = [
  { type: "individual", label: "Fərdi", note: "Özünüz üçün göndərişlər, kartla və ya nağd ödəniş." },
  { type: "business", label: "Biznes", note: "Şirkət balansı, komanda, API açarları və aylıq hesab-faktura." },
];
const field = "!gap-2 transition-colors focus-within:shadow-[0_0_0_3px_rgba(199,33,39,0.12)]";

export function RegisterScreen() {
  const router = useRouter();
  const { lang } = useI18n();
  const [type, setType] = useState<AccountType>("individual");
  const [phone, setPhone] = useState("");
  const [agree, setAgree] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  const submit = async () => {
    setError("");
    if (!agree) return setError("Davam etmək üçün şərtlərlə razılaşın.");
    setBusy(true);
    try {
      const sent = await apiPost<{ resend_after: number }>("/auth/otp", { phone }, lang);
      saveSmsFlow({ flow: "login", phone, type, resendAfter: sent.resend_after });
      router.push("/login/verify");
    } catch (e) {
      setError(errorText(e, lang));
      setBusy(false);
    }
  };

  return (
    <AuthLayout title={<>Hesab yaradın.<br />Bir dəqiqəyə.</>} sub="Telefon nömrənizi təsdiqləyin — sifarişlər, ünvanlar və ödənişlər bir yerdə olsun.">
      <form className="contents" onSubmit={(e) => { e.preventDefault(); submit(); }}>
        <h2 className="text-[34px] font-bold text-ink">Qeydiyyat</h2>
        <div className="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Hesab növü">
          {TYPES.map((t) => (
            <button
              key={t.type}
              type="button"
              role="radio"
              aria-checked={type === t.type}
              onClick={() => setType(t.type)}
              className={clsx("min-w-0 rounded-3xl p-3 text-center text-sm font-semibold", type === t.type ? "bg-brand-surface text-link" : "bg-surface text-ink")}
            >
              {t.label}
            </button>
          ))}
        </div>
        <p className="-mt-2 text-sm text-muted">{TYPES.find((t) => t.type === type)?.note}</p>
        <BoxField label="Telefon nömrəsi" normalCase className={field}>
          <input className={authInput} required type="tel" inputMode="tel" autoComplete="tel" value={phone} onChange={(e) => setPhone(e.target.value)} placeholder="+994 50 123 45 67" />
        </BoxField>
        <label className="flex cursor-pointer items-start gap-2 text-[13px] text-muted">
          <input type="checkbox" checked={agree} onChange={() => setAgree(!agree)} className="mt-0.5 h-3.5 w-3.5 accent-brand-500" />
          <span>
            <Link href="/terms" className="text-link hover:underline">İstifadə şərtləri</Link>, <Link href="/privacy" className="text-link hover:underline">məxfilik siyasəti</Link> ilə tanış oldum və{" "}
            <Link href="/consent" className="text-link hover:underline">şəxsi məlumatların emalına</Link> razıyam.
          </span>
        </label>
        <button type="submit" disabled={busy} aria-busy={busy} className={btn("accent", "lg", "w-full whitespace-pre")}>{"SMS kodu al  →"}</button>
        {error && <p role="alert" className="-mt-2 text-sm font-semibold text-brand-500">{error}</p>}
        <p className="text-sm text-muted">
          Artıq hesabınız var? <Link href="/login" className="font-semibold text-link hover:underline">Daxil olun</Link>
        </p>
        <p className="text-sm text-muted">
          Kuryer kimi işləmək istəyirsiniz? <Link href="/courier/signup" className="font-semibold text-link hover:underline">Kuryer qeydiyyatı  ↗</Link>
        </p>
      </form>
    </AuthLayout>
  );
}
