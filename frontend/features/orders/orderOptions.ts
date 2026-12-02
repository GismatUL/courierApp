import type { Order } from "@/lib/api/types";

/** Delivery timing, as on dostavista.ru: now, a 4-hour interval (cheaper) or an exact time. */
export type Mode = Order["mode"];
export const MODES: { mode: Mode; title: string; text: string; short: string; badge: string }[] = [
  { mode: "fast", title: "Sürətli", text: "İndi · təxmini 30–60 dəqiqə", short: "30–60 dəq", badge: "Sürətli · 30–60 dəq" },
  { mode: "exact", title: "Dəqiq vaxt", text: "Kuryer göstərdiyiniz vaxtda gəlir", short: "Sizin vaxtınız", badge: "Dəqiq vaxt" },
  { mode: "scheduled", title: "Planlı", text: "4 saatlıq interval · daha sərfəli", short: "4 saatlıq interval", badge: "Planlı · 4 saat" },
];
export const MODE_HINT: Record<Mode, string> = {
  fast: "Ən yaxın boş kuryer dərhal yola çıxır.",
  exact: "Götürülmə nöqtəsinin «Gün və vaxt» xanasına dəqiq vaxtı yazın, məs. «Bu gün, 15:00».",
  scheduled: "Nümunə: 15 noyabr, 10:00–14:00. Kuryer bu aralıqda götürüb çatdırır.",
};
export const modeBadge = (m: Mode) => MODES.find((x) => x.mode === m)?.badge ?? "";

/** What is being sent: quick picks that fill in the parcel contents field. */
export const CONTENT_TYPES = ["Sənədlər", "Məhsullar", "İsti yemək", "Güllər", "Tort", "Hədiyyə", "Elektronika", "Digər"];

/** Weight quick picks (kg); the slider still allows any value up to the vehicle's limit. */
export const WEIGHT_PRESETS = [1, 5, 10, 15, 30, 200];

/** Shown next to the declared value (wording of the compensation rules; adjust with the legal terms). */
export const COMPENSATION_NOTE =
  "İtki və ya zədə halında bəyan edilmiş dəyəri və toplanmış nağd məbləği qaydalara uyğun olaraq 3 iş günü ərzində kompensasiya edirik.";
