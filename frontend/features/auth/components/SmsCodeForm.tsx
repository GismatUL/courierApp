"use client";
import { useEffect, useRef, useState, type ReactNode } from "react";
import clsx from "clsx";
import { btn } from "@/components/ui/Button";
import { errorText } from "@/lib/api/client";
import { useI18n } from "@/lib/i18n";

const LENGTH = 6;

type Props = {
  /** Seconds until a new code may be asked for. */
  resendAfter: number;
  submitLabel: string;
  /** Throws to show the error and clear the code. */
  onVerify: (code: string) => Promise<void>;
  /** Sends a new code; resolves to the seconds until the next one. */
  onResend: () => Promise<number>;
  /** Above the code: back link, title, the number. */
  children: ReactNode;
};

/** The 6-digit SMS code with its resend timer (Figma frame 10), used by /login/verify and by the order form. */
export function SmsCodeForm({ resendAfter, submitLabel, onVerify, onResend, children }: Props) {
  const { lang } = useI18n();
  const [code, setCode] = useState<string[]>(Array(LENGTH).fill(""));
  const [left, setLeft] = useState(resendAfter);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [resent, setResent] = useState(false);
  const refs = useRef<(HTMLInputElement | null)[]>([]);
  useEffect(() => { refs.current[0]?.focus(); }, []);
  useEffect(() => { setLeft(resendAfter); }, [resendAfter]);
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

  const verify = async () => {
    setBusy(true);
    setError("");
    try {
      await onVerify(code.join(""));
    } catch (e) {
      setError(errorText(e, lang));
      setCode(Array(LENGTH).fill(""));
      refs.current[0]?.focus();
    } finally {
      setBusy(false);
    }
  };

  const resend = async () => {
    setError("");
    setResent(false);
    try {
      setLeft(await onResend());
      setResent(true);
    } catch (e) {
      setError(errorText(e, lang));
    }
  };

  return (
    <form className="contents" onSubmit={(e) => {
      e.preventDefault();
      if (busy) return;
      if (code.every(Boolean)) verify();
      else refs.current[code.findIndex((x) => !x)]?.focus();
    }}>
      {children}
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
              "h-[67px] w-[72px] min-w-0 rounded-3xl p-4 text-center text-[25px] font-semibold outline-none focus:bg-brand-surface max-sm:px-1",
              d ? "bg-brand-surface text-link" : "bg-surface text-ink",
            )}
          />
        ))}
      </div>
      <button type="submit" disabled={busy} aria-busy={busy} className={btn("accent", "lg", "w-full whitespace-pre")}>{submitLabel}</button>
      {error && <p role="alert" className="-mt-2 text-sm font-semibold text-brand-500">{error}</p>}
      {resent && !error && <p role="status" className="-mt-2 text-sm font-semibold text-emerald-600">Yeni kod göndərildi.</p>}
      {left > 0 ? (
        <p className="text-sm font-medium text-muted">Kodu yenidən göndər · 00:{String(left).padStart(2, "0")}</p>
      ) : (
        <button type="button" onClick={resend} className="text-left text-sm font-medium text-link">Kodu yenidən göndər</button>
      )}
      <a href="tel:+994124000000" className="whitespace-pre-wrap text-sm font-semibold text-link">{"Kod gəlmədi? Dəstək ilə əlaqə saxlayın  ↗"}</a>
    </form>
  );
}
