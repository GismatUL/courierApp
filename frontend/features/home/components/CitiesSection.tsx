import Link from "next/link";
import { Band, H2 } from "@/components/ui/Section";
import { Desk } from "@/components/ui/Responsive";
import { cityHref } from "@/features/cities/cities";

const CITY_LINKS = ["Bakı", "Sumqayıt", "Gəncə", "Mingəçevir", "Şirvan", "Lənkəran", "Şəki", "Quba", "Naxçıvan", "Xırdalan", "Qəbələ"];

/** Cities 2:20228 / 2:20291 */
export function CitiesSection() {
  return (
    <Band className="leading-[1.4] lg:py-16">
      <H2>Təkcə Bakıda yox.<br className="lg:hidden" /> Hər yerdə.</H2>
      <Desk><p className="text-[17px] text-muted">Şəhərinizi seçin, uyğun xidməti və çatdırılma vaxtını görün.</p></Desk>
      <ul className="grid grid-cols-2 gap-x-4 gap-y-6 lg:grid-cols-4 lg:gap-x-6 lg:gap-y-8">
        {[...CITY_LINKS, "Digər şəhərlər"].map((c) => (
          <li key={c}>
            <Link href={c === "Digər şəhərlər" ? "/cities" : cityHref(c)} className="whitespace-pre text-base font-semibold text-link lg:text-lg">
              <span className="lg:hidden">{`${c} ↗`}</span>
              <span className="hidden lg:inline">{c === "Digər şəhərlər" ? "Digər şəhərlər  ↗  ↗" : `${c}  ↗`}</span>
            </Link>
          </li>
        ))}
      </ul>
    </Band>
  );
}
