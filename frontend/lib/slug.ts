/** ASCII URL slug for an Azerbaijani name: "Şəki" → "seki", "Güllər və hədiyyələr" → "guller-ve-hediyyeler". */
export function slugify(name: string): string {
  const map: Record<string, string> = { ə: "e", ç: "c", ğ: "g", ı: "i", ö: "o", ş: "s", ü: "u", İ: "i", Ə: "e", Ç: "c", Ğ: "g", Ö: "o", Ş: "s", Ü: "u", I: "i" };
  return name
    .replace(/[əçğıöşüİƏÇĞÖŞÜI]/g, (c) => map[c] ?? c)
    .toLowerCase()
    .normalize("NFKD")
    .replace(/[̀-ͯ]/g, "")
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-|-$/g, "");
}
