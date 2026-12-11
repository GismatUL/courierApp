import { FigmaIcon } from "@/components/ui/FigmaIcon";
import { Band } from "@/components/ui/Section";
import type { Copy } from "@/lib/texts";

// [icon, title, text]
const BENEFITS = [
  ["money", "Ədalətli qiymət", "Yalnız məsafə, çəki və seçdiyiniz xidmət üçün ödəyin. Gizli ödəniş yoxdur."],
  ["clock", "24/7 yanınızdayıq", "Sifarişdən təhvilədək dəstək komandamız hər zaman əlçatandır."],
  ["shield", "Bağlamanız qorunur", "Bəyan edilmiş dəyərə uyğun sığorta və şəffaf kompensasiya şərtləri."],
];

/** Benefits 2:20219 / 2:20282 */
export function BenefitsSection({ t }: { t: Copy }) {
  const benefits = t.rows("home_benefits", BENEFITS, 3);
  if (!benefits.length) return null;
  return (
    <Band tone="subtle" className="lg:py-16">
      <div className="grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-5">
        {benefits.map(([icon, title, text]) => (
          <div key={title} className="flex flex-col gap-4 rounded-[20px] bg-card p-5 leading-[1.4] lg:rounded-3xl lg:p-6">
            {icon && <FigmaIcon name={icon} className="hidden lg:block" />}
            <h3 className="text-[23px] font-bold text-ink lg:text-2xl">{title}</h3>
            <p className="text-[15px] text-muted lg:text-base">{text}</p>
          </div>
        ))}
      </div>
    </Band>
  );
}
