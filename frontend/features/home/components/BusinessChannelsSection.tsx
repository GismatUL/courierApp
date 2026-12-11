import { Lines } from "@/components/ui/Lines";
import { Band } from "@/components/ui/Section";
import { external, loadSite } from "@/lib/site";
import type { Copy } from "@/lib/texts";

/** Business channels 2:20229 / 2:20292 */
export async function BusinessChannelsSection({ t }: { t: Copy }) {
  const { links } = await loadSite();
  return (
    <Band tone="brand" className="lg:py-12">
      <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-8">
        <div className="flex flex-col gap-6 leading-[1.4] lg:w-[800px] lg:min-w-0 lg:shrink lg:gap-4">
          <h2 className="text-[28px] font-bold text-ink lg:text-[30px]"><Lines breaks="mobile" text={t.s("home_news_title", "Biznes üçün\nfaydalı xəbərlər")} /></h2>
          <p className="text-base text-muted">
            <span className="lg:hidden">{t.s("home_news_text_m", "Tariflər, inteqrasiyalar və çatdırılma məsləhətləri.")}</span>
            <span className="hidden lg:inline">{t.s("home_news_text", "Yeni tariflər, inteqrasiyalar və çatdırılma məsləhətləri.")}</span>
          </p>
        </div>
        {([["Telegram", links.telegram], ["WhatsApp", links.whatsapp]] as const).map(([c, href]) => (
          <a key={c} href={href} {...external(href)} className="whitespace-pre rounded-xl bg-brand-surface p-[18px] text-center text-[15px] font-semibold leading-[1.4] text-ink lg:w-[224px]">{`${c}  ↗`}</a>
        ))}
      </div>
    </Band>
  );
}
