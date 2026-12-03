import Link from "next/link";
import { Band, H2 } from "@/components/ui/Section";

const INTEGRATIONS = [
  { mark: "{ }", t: "API inteqrasiyası", d: "Sifarişləri və statusları mövcud sisteminizdən idarə edin.", m: "Sifarişləri sisteminizdən idarə edin.", l: "API sənədləri", href: "/developers" },
  { mark: "↔", t: "E-ticarət plaginləri", d: "WooCommerce, OpenCart, Shopify və fərdi həllər.", m: "WooCommerce, OpenCart, Shopify və fərdi həllər.", l: "İnteqrasiyaları gör", href: "/integrations" },
  { mark: "↗", t: "Sayt və tətbiq", d: "İstənilən cihazdan, əlavə quraşdırma olmadan sifariş.", m: "İstənilən cihazdan sifariş verin.", l: "Sifariş yarat", href: "/order" },
];

/** Figma "Integrations" (home 2:20224 / mobile 2:20287, business 2:20246). */
export function IntegrationsSection() {
  return (
    <Band className="leading-[1.4] lg:py-[72px]">
      <H2>Sizin sisteminizlə<br className="lg:hidden" /> bir addımda.</H2>
      <div className="grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-5">
        {INTEGRATIONS.map((x) => (
          <div key={x.t} className="flex flex-col gap-4 rounded-[20px] bg-surface p-5 lg:rounded-3xl lg:p-6">
            <p className="hidden text-[30px] font-bold text-link lg:block">{x.mark}</p>
            <h3 className="text-[23px] font-bold text-ink">{x.t}</h3>
            <p className="text-[15px] text-muted lg:text-base"><span className="lg:hidden">{x.m}</span><span className="hidden lg:inline">{x.d}</span></p>
            <Link href={x.href} className="text-sm font-semibold text-link">{x.l}&nbsp;&nbsp;↗</Link>
          </div>
        ))}
      </div>
    </Band>
  );
}
