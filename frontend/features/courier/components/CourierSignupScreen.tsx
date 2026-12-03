"use client";
import { useEffect, useState, type FormEvent } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { AuthLayout } from "@/features/auth/components/AuthLayout";
import { BoxField } from "@/components/ui/BoxField";
import { btn } from "@/components/ui/Button";
import { SelectChevron } from "@/components/ui/Chevron";
import { apiGet, apiPost, errorText } from "@/lib/api/client";
import { saveSmsFlow } from "@/features/auth/session";
import type { City } from "@/lib/api/types";
import { useI18n } from "@/lib/i18n";
import { external, type Links } from "@/lib/site";

/* Figma frame "07 · Kuryer qeydiyyatı" (2:20257), workspace 2:20259. Step 2 is the SMS screen (frame 10). */

const input = "w-full bg-transparent text-[15px] font-semibold text-ink outline-none";
const VEHICLES = [
  ["foot", "Piyada"],
  ["moto", "Moto"],
  ["car", "Avtomobil"],
  ["truck", "Yük maşını"],
] as const;

export function CourierSignupScreen({ links }: { links: Pick<Links, "appStore" | "googlePlay"> }) {
  const router = useRouter();
  const { lang } = useI18n();
  const [cities, setCities] = useState<City[]>([]);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    apiGet<City[]>("/cities", { lang }).then(setCities, (e) => setError(errorText(e, lang)));
  }, [lang]);

  const submit = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    setBusy(true);
    setError("");
    try {
      // The API sends the SMS code with the application; step 2 (frame 10) confirms it.
      const sent = await apiPost<{ resend_after: number }>("/courier-applications", {
        name: f.get("name"), phone: f.get("phone"), city_id: Number(f.get("city_id")), vehicle: f.get("vehicle"),
        adult: f.get("adult") === "on", consent: f.get("consent") === "on",
      }, lang);
      saveSmsFlow({ flow: "courier", phone: String(f.get("phone") ?? ""), resendAfter: sent.resend_after });
      router.push("/login/verify");
    } catch (err) {
      setError(errorText(err, lang));
      setBusy(false);
    }
  };

  return (
    <AuthLayout
      art="signup"
      eyebrow="SƏRBƏST QRAFİK. GÜNDƏLİK QAZANC."
      title={<>İlk sifarişinə<br />10 dəqiqə qalıb.</>}
      sub="Məlumatlarını yaz, nömrəni təsdiqlə və uyğun sifarişləri qəbul etməyə başla."
    >
        {/* Account form 2:22175 */}
        <form onSubmit={submit} className="contents">
          <h2 className="text-[32px] font-bold text-ink">Kuryer qeydiyyatı</h2>
          <p className="whitespace-pre-wrap text-[13px] font-semibold text-link">{"1 / 2  ·  Şəxsi məlumatlar"}</p>
          <BoxField label="Ad və soyad" normalCase><input className={input} name="name" required maxLength={100} autoComplete="name" placeholder="Adınızı daxil edin" /></BoxField>
          <BoxField label="Telefon nömrəsi" normalCase><input className={input} name="phone" required type="tel" autoComplete="tel" placeholder="+994 50 123 45 67" /></BoxField>
          <BoxField label="Şəhər" normalCase>
            <SelectChevron>
              {/* keyed so the default (Bakı) applies once the list has loaded */}
              <select key={cities.length} name="city_id" required className={`${input} cursor-pointer appearance-none pr-6`} defaultValue={cities.find((c) => c.name === "Bakı")?.id ?? ""}>
                {cities.length === 0 && <option value="">Bakı</option>}
                {cities.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
              </select>
            </SelectChevron>
          </BoxField>
          <BoxField label="Nəqliyyat növü" normalCase>
            <SelectChevron>
              <select name="vehicle" className={`${input} cursor-pointer appearance-none pr-6`} defaultValue="car">
                {VEHICLES.map(([code, label]) => <option key={code} value={code}>{label}</option>)}
              </select>
            </SelectChevron>
          </BoxField>
          <p className="text-xs text-muted">Piyada · Moto · Avtomobil · Yük maşını</p>
          <div className="text-[13px] text-muted">
            <label className="flex items-center gap-2"><input type="checkbox" name="adult" required defaultChecked className="h-3.5 w-3.5 accent-muted" />18 yaşım var və şərtlərlə razıyam.</label>
            <label className="flex items-center gap-2"><input type="checkbox" name="consent" required defaultChecked className="h-3.5 w-3.5 accent-muted" />Şəxsi məlumatların emalına razıyam.</label>
          </div>
          <button type="submit" disabled={busy} aria-busy={busy} className={btn("accent", "lg", "w-full whitespace-pre")}>{"Nömrəni təsdiqlə  →"}</button>
          {error && <p role="alert" className="text-sm font-semibold text-brand-500">{error}</p>}
          <Link href="/login" className="whitespace-pre-wrap text-sm font-semibold text-link">{"Artıq qeydiyyatdan keçmisiniz? Daxil ol  ↗"}</Link>
          <p className="whitespace-pre-wrap text-sm font-medium text-ink">
            Kuryer tətbiqini yüklə<br />
            <a href={links.appStore} {...external(links.appStore)}>{"  App Store"}</a>{"     "}<a href={links.googlePlay} {...external(links.googlePlay)}>▷ Google Play</a>
          </p>
        </form>
    </AuthLayout>
  );
}
