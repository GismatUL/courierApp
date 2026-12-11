import clsx from "clsx";
import type { AboutBlock } from "@/lib/api/types";

/** YouTube player in its privacy-enhanced mode (no cookies until the visitor presses play). */
function YouTube({ id, title }: { id: string; title: string }) {
  return (
    <div className="relative aspect-video w-full overflow-hidden rounded-3xl bg-ink">
      <iframe
        src={`https://www.youtube-nocookie.com/embed/${id}?rel=0`}
        title={title}
        loading="lazy"
        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
        referrerPolicy="strict-origin-when-cross-origin"
        allowFullScreen
        className="absolute inset-0 size-full border-0"
      />
    </div>
  );
}

function Text({ title, paragraphs }: { title: string | null; paragraphs: string[] }) {
  if (!title && paragraphs.length === 0) return null;
  return (
    <div className="flex flex-col gap-4 leading-[1.6]">
      {title && <h2 className="text-[26px] font-bold leading-[1.35] text-ink lg:text-[32px]">{title}</h2>}
      {paragraphs.map((p, i) => <p key={i} className="whitespace-pre-line text-base text-muted lg:text-lg">{p}</p>)}
    </div>
  );
}

function Media({ block }: { block: AboutBlock }) {
  if (block.type === "video" && block.youtube_id) return <YouTube id={block.youtube_id} title={block.title ?? "Video"} />;
  if (block.type === "image" && block.image_url) {
    // eslint-disable-next-line @next/next/no-img-element -- uploaded in the admin, served by the API host
    return <img src={block.image_url} alt={block.title ?? ""} loading="lazy" className="w-full rounded-3xl object-cover" />;
  }
  return null;
}

/** Blocks of the "Haqqımızda" page: text, image or video; media beside the text (left/right) or full width above it. */
export function AboutBlocks({ blocks }: { blocks: AboutBlock[] }) {
  return (
    <div className="flex flex-col gap-12 lg:gap-20">
      {blocks.map((b) => {
        const media = <Media block={b} />;
        const text = <Text title={b.title} paragraphs={b.paragraphs} />;
        const hasText = Boolean(b.title || b.paragraphs.length);

        if (b.type === "text") return <section key={b.id} className="max-w-[820px]">{text}</section>;

        if (b.layout === "full" || !hasText) {
          return (
            <section key={b.id} className="flex flex-col gap-5">
              {media}
              {hasText && <div className="max-w-[820px]">{text}</div>}
            </section>
          );
        }

        return (
          <section key={b.id} className="grid items-center gap-6 lg:grid-cols-2 lg:gap-14">
            <div className={clsx(b.layout === "right" && "lg:order-2")}>{media}</div>
            <div>{text}</div>
          </section>
        );
      })}
    </div>
  );
}
