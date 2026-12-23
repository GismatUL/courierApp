import { BoxField } from "@/components/ui/BoxField";
import { PhoneInput } from "@/components/ui/PhoneInput";
import type { Client } from "@/lib/api/types";
import { formatPhone } from "@/lib/phone";
import { input } from "@/features/orders/orderForm";

/** Who orders: the signed-in account, or the number that is confirmed by SMS when the order is sent. */
export function OrdererField({ me, phone, setPhone }: { me: Client | null; phone: string; setPhone: (phone: string) => void }) {
  return (
    <section className="flex flex-col gap-4 rounded-[20px] bg-card p-5 leading-[1.4] lg:rounded-3xl lg:p-6">
      <h2 className="text-2xl font-bold text-ink">Sifarişçi</h2>
      {me ? (
        <p className="text-sm text-muted">Sifariş <b className="whitespace-nowrap text-ink">{formatPhone(me.phone)}</b> nömrəli hesabınızdan veriləcək.</p>
      ) : (
        <>
          <BoxField label="Telefon nömrəniz" normalCase><PhoneInput className={input} required value={phone} onChange={setPhone} /></BoxField>
          <p className="text-[13px] text-muted">Sifarişi göndərəndə bu nömrəyə SMS kodu gələcək. Hesabınız yoxdursa, avtomatik yaradılacaq.</p>
        </>
      )}
    </section>
  );
}
