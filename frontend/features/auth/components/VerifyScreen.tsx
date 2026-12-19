"use client";
import { useEffect, useRef, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import clsx from "clsx";
import { AuthLayout } from "@/features/auth/components/AuthLayout";
import { btn } from "@/components/ui/Button";
import { afterLogin, readSmsFlow, saveSmsFlow, type SmsFlow } from "@/features/auth/session";
import { apiPost, errorText } from "@/lib/api/client";
import { useI18n } from "@/lib/i18n";
import { refreshMe } from "@/features/auth/useMe";

/* Figma frame "10 · SMS təsdiqi" (2:20272), workspace 2:20274.
   Confirms either a website sign-in (flow "login": signs in, or signs up a new number) or the phone of a
   courier application (flow "courier", from /courier/signup). The flow comes from sessionStorage. */

const LENGTH = 6;
const ENDPOINTS = {
  login: { verify: "/auth/otp/verify", resend: "/auth/otp" },
  courier: { verify: "/courier-applications/verify", resend: "/courier-applications/resend" },
} as const;

export function VerifyScreen() {
  const router = useRouter();
  const { lang } = useI18n();
  const [code, setCode] = useState<string[]>(Array(LENGTH).fill(""));
  const [left, setLeft] = useState(45);
  const [flow, setFlow] = useState<SmsFlow | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [done, setDone] = useState(false);
  const refs = useRef<(HTMLInputElement | null)[]>([]);
  useEffect(() => {
    const f = readSmsFlow();
    if (!f) return router.replace("/login"); // reached without a code being sent
    setFlow(f);
    setLeft(f.resendAfter ?? 45);
    refs.current[0]?.focus();
  }, [router]);
  useEffect(() => {
    if (left <= 0) return;
    const t = setTimeout(() => setLeft(left - 1), 1000);
    return () => clearTimeout(t);
  }, [left]);

  const set = (i: number, v: string) => {
    const digits = v.replace(/\D/g, "");
    if (digits.length > 1) {
      // Paste of the full code
      const next = digits.slice(0, LENGTH).split("");
      setCode([...next, ...Array(LENGTH - next.length).fill("")]);
      refs.current[Math.min(next.length, LENGTH - 1)]?.focus();
      return;
    }
    setCode((c) => c.map((x, j) => (j === i ? digits : x)));
    if (digits && i < LENGTH - 1) refs.current[i + 1]?.focus();
  };
  const filled = code.every(Boolean);

  const verify = async () => {
    if (!flow) return;
    setBusy(true);
    setError("");
    try {
      await apiPost(ENDPOINTS[flow.flow].verify, { phone: flow.phone, code: code.join(""), type: flow.flow === "login" ? flow.type : undefined }, lang);
      try { sessionStorage.removeItem("sms-flow"); } catch {}
      if (flow.flow === "login") { refreshMe(); router.push(afterLogin()); }
      else { setDone(true); setBusy(false); }
    } catch (e) {
      setError(errorText(e, lang));
      setCode(Array(LENGTH).fill(""));
      refs.current[0]?.focus();
      setBusy(false);
    }
  };

  const resend = async () => {
    if (!flow) return;
    setError("");
    try {
      const sent = await apiPost<{ resend_after: number }>(ENDPOINTS[flow.flow].resend, { phone: flow.phone }, lang);
      setLeft(sent.resend_after);
      saveSmsFlow({ ...flow, resendAfter: sent.resend_after });
    } catch (e) {
      setError(errorText(e, lang));
    }
  };

  if (done)
    return (
      <AuthLayout>
        <h2 className="text-[32px] font-bold text-ink">Nömrəniz təsdiqləndi.</h2>
        <p className="text-base text-muted">Müraciətiniz qəbul edildi. Menecerimiz tezliklə sizinlə əlaqə saxlayacaq.</p>
        <Link href="/courier" className={btn("accent", "lg", "w-full whitespace-pre")}>{"Kuryer səhifəsinə qayıt  →"}</Link>
      </AuthLayout>
    );

  return (
    <AuthLayout>
      <form className="contents" onSubmit={(e) => {
        e.preventDefault();
        if (filled) verify();
        else refs.current[code.findIndex((x) => !x)]?.focus();
      }}>
        <Link href={flow?.flow === "courier" ? "/courier/signup" : "/login"} className="whitespace-pre text-sm font-semibold text-link">{"←  Nömrəni dəyiş"}</Link>
        <h2 className="text-[32px] font-bold text-ink">SMS kodunu yazın.</h2>
        <p className="text-base text-muted">Təsdiq kodunu {flow?.phone ?? "…"}<br />nömrəsinə göndərdik.</p>
        <div className="flex gap-3">
          {code.map((d, i) => (
            <input
              key={i}
              ref={(el) => { refs.current[i] = el; }}
              value={d}
              onChange={(e) => set(i, e.target.value)}
              onKeyDown={(e) => { if (e.key === "Backspace" && !d && i > 0) refs.current[i - 1]?.focus(); }}
              inputMode="numeric"
              autoComplete={i === 0 ? "one-time-code" : "off"}
              maxLength={LENGTH}
              aria-label={`Kodun ${i + 1}-ci rəqəmi`}
              placeholder="—"
              className={clsx(
                "h-[67px] w-[72px] min-w-0 rounded-3xl p-4 text-center text-[25px] font-semibold outline-none focus:bg-brand-surface",
                d ? "bg-brand-surface text-link" : "bg-surface text-ink",
              )}
            />
          ))}
        </div>
        <button type="submit" disabled={busy} aria-busy={busy} className={btn("accent", "lg", "w-full whitespace-pre")}>
          {flow?.flow === "courier" ? "Nömrəni təsdiqlə  →" : "Təsdiqlə və daxil ol  →"}
        </button>
        {error && <p role="alert" className="-mt-2 text-sm font-semibold text-brand-500">{error}</p>}
        {left > 0 ? (
          <p className="text-sm font-medium text-muted">Kodu yenidən göndər · 00:{String(left).padStart(2, "0")}</p>
        ) : (
          <button type="button" onClick={resend} className="text-left text-sm font-medium text-link">Kodu yenidən göndər</button>
        )}
        <a href="tel:+994124000000" className="whitespace-pre-wrap text-sm font-semibold text-link">{"Kod gəlmədi? Dəstək ilə əlaqə saxlayın  ↗"}</a>
      </form>
    </AuthLayout>
  );
}
