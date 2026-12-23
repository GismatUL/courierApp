import { Container } from "@/components/ui/Container";
import { SmsCodeForm } from "@/features/auth/components/SmsCodeForm";

/** Last step for a visitor who is not signed in: the SMS code confirms the number, then the account and the order are created. */
export function OrderVerify({ phone, resendAfter, onVerify, onResend, onBack }: {
  phone: string; resendAfter: number; onVerify: (code: string) => Promise<void>; onResend: () => Promise<number>; onBack: () => void;
}) {
  return (
    <div className="bg-surface">
      <Container className="py-10 leading-[1.4] lg:py-16">
        <div className="mx-auto flex max-w-[576px] flex-col gap-6 rounded-3xl bg-card p-6 sm:p-10">
          <SmsCodeForm resendAfter={resendAfter} submitLabel={"Təsdiqlə və sifariş et  →"} onVerify={onVerify} onResend={onResend}>
            <button type="button" onClick={onBack} className="whitespace-pre text-left text-sm font-semibold text-link">{"←  Sifarişə qayıt"}</button>
            <h1 className="text-[32px] font-bold text-ink">Nömrənizi təsdiqləyin.</h1>
            <p className="text-base text-muted">6 rəqəmli SMS kodunu <b className="whitespace-nowrap text-ink">{phone}</b> nömrəsinə göndərdik.</p>
            <p className="rounded-xl bg-brand-surface p-4 text-sm font-medium text-ink">
              Kodu yazdıqdan sonra sifarişiniz yaradılacaq. Bu nömrə ilə hesabınız yoxdursa, o da avtomatik açılacaq.
            </p>
          </SmsCodeForm>
        </div>
      </Container>
    </div>
  );
}
