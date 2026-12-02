import { AZ_PLACES, AZ_REGIONS } from "./regions";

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

export const cityHref = (name: string) => `/cities/${slugify(name)}`;

export type CityInfo = { name: string; slug: string; region: string; neighbours: string[]; speed: string; speedNote: string; vehicles: string };

/** City page facts. Delivery times are the service promise per area; check them against operations. */
export function cityInfo(slug: string): CityInfo | null {
  for (const r of AZ_REGIONS) {
    const name = r.places.find((p) => slugify(p) === slug);
    if (!name) continue;
    const neighbours = r.places.filter((p) => p !== name);
    if (name === "Bakı")
      return { name, slug, region: r.region, neighbours: ["Sumqayıt", "Xırdalan", "Abşeron"], speed: "30–60 dəqiqə", speedNote: "Şəhər daxilində sürətli çatdırılma: ən yaxın kuryer dərhal yola çıxır.", vehicles: "Piyada, moto, avtomobil və yük maşını" };
    if (r.region === "Abşeron-Xızı")
      return { name, slug, region: r.region, neighbours: ["Bakı", ...neighbours], speed: "1–2 saat", speedNote: "Bakı ilə arasında gün ərzində bir neçə dəfə, şəhər daxilində isə sürətli çatdırılma.", vehicles: "Moto, avtomobil və yük maşını" };
    return { name, slug, region: r.region, neighbours, speed: "Həmin gün", speedNote: "Bakıdan və Bakıya şəhərlərarası çatdırılma həmin gün, uzaq rayonlara növbəti gün.", vehicles: "Avtomobil və yük maşını; şəhər daxilində moto" };
  }
  return null;
}

export const ALL_CITY_SLUGS = AZ_PLACES.map(slugify);

export type Solution = {
  slug: string; icon: string; title: string; short: string; lead: string;
  points: [string, string][]; vehicle: string; extras: string[]; business: boolean;
};

/** Industry landing pages (dostavista.ru "Интернет-заказы", "Одежда", … equivalents). */
export const SOLUTIONS: Solution[] = [
  {
    slug: "onlayn-magazalar", icon: "box", title: "Onlayn mağazalar", short: "Qapıda ödənişin qəbulu",
    lead: "Sifarişləri alıcılarınıza həmin gün çatdırırıq, nağd pulu toplayıb hesabınıza köçürürük.",
    points: [["Qapıda ödəniş", "Kuryer alıcıdan nağd pulu alır, məbləğ balansınıza köçürülür."], ["Çoxnöqtəli marşrut", "Bir sifarişdə 10-a qədər ünvan: anbardan bütün alıcılara bir kuryerlə."], ["API və CSV", "Sifarişləri saytınızdan avtomatik yaradın, statusları sistemə qaytarın."], ["Brendli SMS", "Alıcı izləmə linki ilə SMS alır, «kuryer hardadır?» zəngləri azalır."]],
    vehicle: "Moto və ya avtomobil", extras: ["Alıcıdan nağd pul toplama", "Alıcıya SMS", "Qapıdan qapıya"], business: true,
  },
  {
    slug: "geyim", icon: "bag", title: "Geyim və ayaqqabı", short: "Sınaq və geri qaytarma",
    lead: "Alıcı geyimi yerində sınaya bilsin: uyğun gəlməyəni kuryer elə həmin gün sizə qaytarır.",
    points: [["Sınaq vaxtı", "Kuryer qeyd etdiyiniz müddət qədər gözləyir."], ["Qismən alış", "Alıcı yalnız götürdüyü məhsulların pulunu ödəyir."], ["Geri qaytarma", "Qaytarılan məhsul eyni gün mağazanıza çatır."], ["Səliqəli daşınma", "Paltarlar əzilmədən, qablaşdırma ilə daşınır."]],
    vehicle: "Moto və ya avtomobil", extras: ["Alıcıdan nağd pul toplama", "Kuryerə qeyd: sınaq vaxtı"], business: true,
  },
  {
    slug: "restoranlar", icon: "food", title: "Restoranlar və kafelər", short: "İsti və vaxtında",
    lead: "Yemək mətbəxdən çıxan kimi yola düşür. Termoçanta ilə isti, dəqiq vaxtla vaxtında.",
    points: [["Termoçanta", "İsti və soyuq yeməklər temperaturunu saxlayır."], ["Sürətli kuryer", "Ən yaxın moto kuryer 30–60 dəqiqəyə çatdırır."], ["Pik saatlar", "Nahar və axşam saatlarında əlavə kuryerlər."], ["Öz çatdırılma xidmətiniz kimi", "Alıcıya SMS restoranınızın adı ilə gedir."]],
    vehicle: "Moto", extras: ["Termoçanta", "Sürətli çatdırılma", "Alıcıya SMS"], business: true,
  },
  {
    slug: "senedler", icon: "doc", title: "Sənədlər", short: "İmzadan imzaya",
    lead: "Müqavilə, akt və ya etibarnamə: kuryer sənədi götürür, imzalatdırıb geri gətirir.",
    points: [["Geri dönüşlü marşrut", "A → B → A: imzalanmış sənəd elə həmin gün sizdədir."], ["Dəqiq vaxt", "Kuryer görüşə göstərdiyiniz vaxtda gəlir."], ["Piyada kuryer", "Mərkəzdə tıxacsız və sərfəli."], ["Fotoşəkilli təhvil", "Təhvil anı fotoşəkil və qəbul edənin adı ilə təsdiqlənir."]],
    vehicle: "Piyada və ya moto", extras: ["Dəqiq vaxt", "Əlavə nöqtə (geri qaytarma)"], business: false,
  },
  {
    slug: "erzaq", icon: "bag", title: "Ərzaq və məhsullar", short: "Termoçanta ilə",
    lead: "Marketlər və ərzaq mağazaları üçün: sifariş toplanan kimi alıcıya çatdırırıq.",
    points: [["Termoçanta", "Soyuq və dondurulmuş məhsullar üçün."], ["Ağır səbətlər", "Avtomobil 200 kq-dək, yükdaşıyan köməkçi ilə."], ["Planlı çatdırılma", "4 saatlıq intervalda daha sərfəli."], ["Qapıda ödəniş", "Nağd pulu kuryer toplayır."]],
    vehicle: "Avtomobil", extras: ["Termoçanta", "Planlı interval", "Qapıdan qapıya"], business: true,
  },
  {
    slug: "guller-ve-hediyyeler", icon: "flower", title: "Güllər və hədiyyələr", short: "Xüsusi anlara qayğı",
    lead: "Buketlər və hədiyyələr dəqiq vaxtda, ehtiyatla. Sürpriz olsun deyə alıcıya əvvəlcədən zəng etmirik.",
    points: [["Dəqiq vaxt", "Ad günü səhəri və ya görüş saatına."], ["Kövrək bağlama", "Kuryer buketi və tortu xüsusi ehtiyatla daşıyır."], ["Kontaktsız təhvil", "İstəsəniz qapıya qoyub fotoşəkil göndəririk."], ["Bayram günləri", "8 Mart və Novruzda əlavə kuryerlər."]],
    vehicle: "Avtomobil", extras: ["Dəqiq vaxt", "Kövrək bağlama", "Kontaktsız çatdırılma"], business: false,
  },
  {
    slug: "aptek", icon: "shield", title: "Aptek məhsulları", short: "Diqqətli daşınma",
    lead: "Apteklər üçün: dərmanları və tibbi məhsulları ehtiyatla, qeyd olunan şərtlərlə çatdırırıq.",
    points: [["Ehtiyatlı daşınma", "Kövrək və temperatur həssas məhsullar üçün termoçanta."], ["Sürətli çatdırılma", "Təcili sifarişlər 30–60 dəqiqəyə."], ["Qəbul edənin təsdiqi", "Təhvil ad və fotoşəkil ilə qeyd olunur."], ["Qapıda ödəniş", "Nağd pulu kuryer toplayır."]],
    vehicle: "Piyada və ya moto", extras: ["Termoçanta", "Kövrək bağlama"], business: true,
  },
  {
    slug: "mebel-ve-iri-yukler", icon: "truck", title: "Mebel və iri əşyalar", short: "1 500 kq-dək yüklər",
    lead: "Divan, soyuducu və ya ofis köçü: yük maşını və yükdaşıyan köməkçilərlə.",
    points: [["Yük maşını", "1 500 kq-dək yük, iri ölçülü əşyalar."], ["Yükdaşıyan köməkçi", "Mərtəbəyə qaldırma və endirmə."], ["Çoxnöqtəli marşrut", "Mağaza → anbar → alıcı bir sifarişdə."], ["Bəyan edilmiş dəyər", "Bahalı əşyalar üçün artırılmış kompensasiya."]],
    vehicle: "Yük maşını", extras: ["Yükdaşıyan köməkçi", "İri ölçülü bağlama"], business: false,
  },
];

export const solution = (slug: string) => SOLUTIONS.find((s) => s.slug === slug) ?? null;
export const solutionHref = (slug: string) => `/solutions/${slug}`;
