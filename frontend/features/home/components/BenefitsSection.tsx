import { FigmaIcon } from "@/components/ui/FigmaIcon";
import { Band } from "@/components/ui/Section";

// [icon, title, desktop text, mobile text]
const BENEFITS = [
  ["money", "Ədalətli qiymət", "Yalnız məsafə, çəki və seçdiyiniz xidmət üçün ödəyin. Gizli ödəniş yoxdur.", "Məsafə, çəki və seçdiyiniz xidmət üçün ödəyin. Gizli ödəniş yoxdur."],
  ["clock", "24/7 yanınızdayıq", "Sifarişdən təhvilədək dəstək komandamız hər zaman əlçatandır.", "Sifarişdən təhvilədək hər zaman əlçatan dəstək."],
  ["shield", "Bağlamanız qorunur", "Bəyan edilmiş dəyərə uyğun sığorta və şəffaf kompensasiya şərtləri.", "Bəyan edilmiş dəyərə uyğun sığorta və şəffaf kompensasiya."],
];

/** Benefits 2:20219 / 2:20282 */
export function BenefitsSection() {
  return (
    <Band tone="subtle" className="lg:py-16">
      <div className="grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-5">
        {BENEFITS.map(([icon, t, d, m]) => (
          <div key={t} className="flex flex-col gap-4 rounded-[20px] bg-card p-5 leading-[1.4] lg:rounded-3xl lg:p-6">
            <FigmaIcon name={icon} className="hidden lg:block" />
            <h3 className="text-[23px] font-bold text-ink lg:text-2xl">{t}</h3>
            <p className="text-[15px] text-muted lg:text-base"><span className="lg:hidden">{m}</span><span className="hidden lg:inline">{d}</span></p>
          </div>
        ))}
      </div>
    </Band>
  );
}
