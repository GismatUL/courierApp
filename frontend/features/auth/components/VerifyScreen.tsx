"use client";
import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { AuthLayout } from "@/features/auth/components/AuthLayout";
import { SmsCodeForm } from "@/features/auth/components/SmsCodeForm";
import { btn } from "@/components/ui/Button";
import { afterLogin, readSmsFlow, saveSmsFlow, type SmsFlow } from "@/features/auth/session";
import { apiPost } from "@/lib/api/client";
import { useI18n } from "@/lib/i18n";
import { refreshMe } from "@/features/auth/useMe";

/* Figma frame "10 · SMS təsdiqi" (2:20272), workspace 2:20274.
   Confirms either a website sign-in (flow "login": signs in, or signs up a new number) or the phone of a
   courier application (flow "courier", from /courier/signup). The flow comes from sessionStorage. */

const ENDPOINTS = {
  login: { verify: "/auth/otp/verify", resend: "/auth/otp" },
  courier: { verify: "/courier-applications/verify", resend: "/courier-applications/resend" },
} as const;

export function VerifyScreen() {
  const router = useRouter();
  const { lang } = useI18n();
  const [flow, setFlow] = useState<SmsFlow | null>(null);
  const [done, setDone] = useState(false);
  useEffect(() => {
    const f = readSmsFlow();
    if (!f) return router.replace("/login"); // reached without a code being sent
    setFlow(f);
  }, [router]);

  const verify = async (code: string) => {
    if (!flow) return;
    await apiPost(ENDPOINTS[flow.flow].verify, { phone: flow.phone, code, type: flow.flow === "login" ? flow.type : undefined }, lang);
    try { sessionStorage.removeItem("sms-flow"); } catch {}
    if (flow.flow === "login") { refreshMe(); router.push(afterLogin()); }
    else setDone(true);
  };

  const resend = async () => {
    if (!flow) return 0;
    const sent = await apiPost<{ resend_after: number }>(ENDPOINTS[flow.flow].resend, { phone: flow.phone }, lang);
    saveSmsFlow({ ...flow, resendAfter: sent.resend_after });
    return sent.resend_after;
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
      <SmsCodeForm
        resendAfter={flow?.resendAfter ?? 45}
        submitLabel={flow?.flow === "courier" ? "Nömrəni təsdiqlə  →" : "Təsdiqlə və daxil ol  →"}
        onVerify={verify}
        onResend={resend}
      >
        <Link href={flow?.flow === "courier" ? "/courier/signup" : "/login"} className="whitespace-pre text-sm font-semibold text-link">{"←  Nömrəni dəyiş"}</Link>
        <h2 className="text-[32px] font-bold text-ink">SMS kodunu yazın.</h2>
        <p className="text-base text-muted">Təsdiq kodunu {flow?.phone ?? "…"}<br />nömrəsinə göndərdik.</p>
      </SmsCodeForm>
    </AuthLayout>
  );
}
