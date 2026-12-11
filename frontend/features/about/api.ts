import { apiGet } from "@/lib/api/client";
import type { AboutInfo } from "@/lib/api/types";

/** Shown while the API is down: the starting text of the page. */
const FALLBACK: AboutInfo = {
  title: "Haqqımızda",
  lead: "Kuryer.net — Azərbaycan boyu, qapıdan qapıya çatdırılma.",
  blocks: [
    { id: 1, type: "text", title: "Biz kimik", layout: "full", image_url: null, youtube_id: null,
      paragraphs: ["Kuryer.net Azərbaycanın hər yerində sənəddən iri yükə qədər hər şeyi çatdıran kuryer xidmətidir.", "Fərdi müştərilərə və bizneslərə sürətli, şəffaf qiymətli və izlənilə bilən çatdırılma təklif edirik."] },
  ],
};

/** "Haqqımızda" from the admin (Sayt › Haqqımızda). */
export async function loadAbout(): Promise<AboutInfo> {
  try {
    return await apiGet<AboutInfo>("/about");
  } catch {
    return FALLBACK;
  }
}
