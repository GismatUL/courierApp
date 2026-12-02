import type { Metadata } from "next";
import { LegalPage, type LegalSection } from "@/features/legal/components/LegalPage";
import { SUPPORT } from "@/lib/site";

export const metadata: Metadata = { title: "İstifadə şərtləri — Kuryer.net" };

const SECTIONS: LegalSection[] = [
  { id: "general", title: "Ümumi müddəalar", paragraphs: [
    `Bu şərtlər ${SUPPORT.company} («Kuryer.net») ilə saytdan, mobil tətbiqdən və ya API vasitəsilə çatdırılma sifariş edən şəxs («Müştəri») arasındakı münasibətləri tənzimləyir.`,
    "Sifariş verməklə Müştəri bu şərtləri, məxfilik siyasətini və tariflərlə tanış olduğunu təsdiqləyir.",
  ] },
  { id: "order", title: "Sifarişin verilməsi", paragraphs: [
    "Müştəri götürülmə və çatdırılma ünvanlarını, əlaqə şəxslərini, bağlamanın tərkibini, çəkisini və bəyan edilmiş dəyərini düzgün göstərməlidir.",
    "Çatdırılma rejimləri: «Sürətli» — ən yaxın boş kuryer dərhal yola çıxır; «Dəqiq vaxt» — kuryer göstərilən vaxtda gəlir; «Planlı» — götürülmə və çatdırılma 4 saatlıq interval daxilində həyata keçirilir.",
    "Sifariş kuryer təyin olunana və ya bağlama götürülənə qədər pulsuz ləğv edilə bilər. Kuryer götürülmə nöqtəsinə çatdıqdan sonra ləğv zamanı gəliş haqqı tutula bilər.",
  ] },
  { id: "price", title: "Qiymət və ödəniş", paragraphs: [
    "Qiymət sifariş zamanı məsafə, nəqliyyat növü, çəki, dayanacaqların sayı və əlavə xidmətlərə görə hesablanır və təsdiqdən sonra dəyişmir. Gözləmə, əlavə nöqtə və ya marşrutun dəyişməsi tariflərə uyğun əlavə hesablanır.",
    "Ödəniş üsulları: kuryerə nağd, bank kartı ilə onlayn, şirkət balansından və ya müqavilə əsasında bank köçürməsi ilə.",
    "Kuryer alıcıdan nağd pul topladıqda məbləğ çatdırılmadan sonra Müştərinin balansına köçürülür.",
  ] },
  { id: "prohibited", title: "Qadağan olunmuş göndərişlər", paragraphs: [
    "Silah, sursat, partlayıcı, yanar və zəhərli maddələr, narkotik vasitələr, qanunla dövriyyəsi məhdudlaşdırılmış mallar, canlı heyvanlar, nağd pul və qiymətli kağızlar, həmçinin qablaşdırılmadan daşınması təhlükəli olan əşyalar qəbul edilmir.",
    "Kuryer bağlamanın qadağan olunmuş əşya ehtiva etdiyindən şübhələndikdə onu götürməkdən imtina edə bilər.",
  ] },
  { id: "compensation", title: "Məsuliyyət və kompensasiya", paragraphs: [
    "Bağlama itdikdə və ya zədələndikdə Kuryer.net bəyan edilmiş dəyər həddində kompensasiya ödəyir. Tarifə daxil olan dəyər həddindən yuxarı məbləğ üçün sığorta haqqı sifarişin qiymətinə əlavə olunur.",
    "Kuryerin topladığı nağd pul itdikdə məbləğ tam kompensasiya edilir.",
    "Kompensasiya müraciət qəbul edildikdən sonra 3 iş günü ərzində Müştərinin balansına və ya hesabına ödənilir. Müraciət çatdırılmadan sonra 3 gün ərzində sifariş nömrəsi və zərəri göstərən fotoşəkillərlə göndərilməlidir.",
    "Kövrək bağlama sifarişdə «Kövrək» kimi qeyd edilməli və uyğun qablaşdırılmalıdır; qeyd edilməmiş və ya qablaşdırılmamış kövrək əşyaların zədələnməsinə görə məsuliyyət məhdudlaşdırılır.",
  ] },
  { id: "contactless", title: "Kontaktsız çatdırılma", paragraphs: [
    "Müştəri «Kontaktsız çatdırılma» seçdikdə kuryer bağlamanı göstərilən ünvanda qapının ağzına qoyur və fotoşəkil ilə təsdiqləyir. Bu halda təhvil fotoşəkil anından baş tutmuş sayılır.",
    "Nağd pul toplanan sifarişlərdə kontaktsız çatdırılma mümkün deyil.",
  ] },
  { id: "contacts", title: "Əlaqə", paragraphs: [
    `Suallar və iddialar üçün: ${SUPPORT.phone}, ${SUPPORT.email}. Hüquqi ünvan: ${SUPPORT.address}.`,
  ] },
];

export default function TermsPage() {
  return <LegalPage title="İstifadə şərtləri" lead="Sifariş, ödəniş, ləğv və kompensasiya qaydaları." updated="2 dekabr 2026" sections={SECTIONS} />;
}
