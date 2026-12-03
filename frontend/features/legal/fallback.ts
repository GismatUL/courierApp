import type { Support } from "@/lib/site";
import type { LegalSection } from "@/features/legal/components/LegalPage";

export type LegalSlug = "terms" | "privacy" | "consent";
export type LegalContent = { title: string; lead: string; updated: string; sections: LegalSection[] };

/** The bundled texts, shown only while GET /legal/{slug} can't be reached. */
export const LEGAL_FALLBACK: Record<LegalSlug, (SUPPORT: Support) => LegalContent> = {
  terms: (SUPPORT) => ({
    title: "İstifadə şərtləri", lead: "Sifariş, ödəniş, ləğv və kompensasiya qaydaları.", updated: "2 dekabr 2026",
    sections: [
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
    ],
  }),
  privacy: (SUPPORT) => ({
    title: "Məxfilik siyasəti", lead: "Hansı məlumatları topladığımız, nə üçün istifadə etdiyimiz və necə qoruduğumuz.", updated: "2 dekabr 2026",
    sections: [
  { id: "what", title: "Hansı məlumatları toplayırıq", paragraphs: [
    "Hesab məlumatları: telefon nömrəsi, ad, e-poçt, şirkət adı (biznes hesabları üçün).",
    "Sifariş məlumatları: ünvanlar, əlaqə şəxslərinin adları və telefonları, bağlama haqqında məlumat, ödəniş üsulu və tarixçəsi.",
    "Texniki məlumatlar: IP ünvanı, brauzer və cihaz növü, sessiya kukiləri (giriş və təhlükəsizlik üçün).",
  ] },
  { id: "why", title: "Məlumatlardan necə istifadə edirik", paragraphs: [
    "Sifarişi yerinə yetirmək: kuryer ünvanı və alıcının telefonunu yalnız sifariş müddətində görür.",
    "Status bildirişləri (SMS, e-poçt), hesab-fakturalar və dəstək xidməti.",
    "Xidmətin təhlükəsizliyi və fırıldaqçılığın qarşısının alınması. Marketinq bildirişləri yalnız razılığınızla göndərilir və kabinetdə söndürülə bilər.",
  ] },
  { id: "share", title: "Məlumatların ötürülməsi", paragraphs: [
    "Məlumatlar yalnız sifarişin icrası üçün lazım olan tərəflərə ötürülür: kuryer, ödəniş provayderi, SMS provayderi. Məlumatlarınızı satmırıq.",
    "Dövlət orqanlarına məlumat yalnız Azərbaycan Respublikasının qanunvericiliyində nəzərdə tutulmuş hallarda verilir.",
  ] },
  { id: "storage", title: "Saxlama və qorunma", paragraphs: [
    "Məlumatlar şifrələnmiş əlaqə ilə ötürülür və giriş hüquqları məhdud olan serverlərdə saxlanılır.",
    "Sifariş məlumatları mühasibat və hüquqi tələblərə uyğun müddətdə saxlanılır, sonra silinir və ya anonimləşdirilir.",
  ] },
  { id: "rights", title: "Hüquqlarınız", paragraphs: [
    `Məlumatlarınızla tanış olmaq, düzəltmək və ya silinməsini tələb etmək üçün ${SUPPORT.email} ünvanına yazın. Ad və e-poçtu kabinetin «Profil» bölməsində özünüz dəyişə bilərsiniz.`,
  ] },
    ],
  }),
  consent: (SUPPORT) => ({
    title: "Şəxsi məlumatların emalına razılıq", lead: "Saytdakı formaları göndərərkən verdiyiniz razılığın mətni.", updated: "2 dekabr 2026",
    sections: [
  { id: "scope", title: "Razılığın predmeti", paragraphs: [
    `Saytda forma göndərməklə (qeydiyyat, sifariş, biznes təklifi, kuryer müraciəti) siz ${SUPPORT.company} tərəfindən «Fərdi məlumatlar haqqında» Azərbaycan Respublikasının Qanununa uyğun olaraq şəxsi məlumatlarınızın emalına razılıq verirsiniz.`,
  ] },
  { id: "data", title: "Emal olunan məlumatlar", paragraphs: [
    "Ad, telefon nömrəsi, e-poçt, şirkət adı, ünvanlar və formada göstərdiyiniz digər məlumatlar.",
  ] },
  { id: "purpose", title: "Məqsəd və müddət", paragraphs: [
    "Məlumatlar müraciətə cavab vermək, sifarişi icra etmək və müqavilə bağlamaq üçün emal olunur. Razılıq geri götürülənə qədər qüvvədədir.",
  ] },
  { id: "withdraw", title: "Razılığın geri götürülməsi", paragraphs: [
    `Razılığı istənilən vaxt ${SUPPORT.email} ünvanına yazılı müraciətlə geri götürə bilərsiniz. Bu, artıq icra olunmuş sifarişlərə aid qanuni saxlama tələblərinə təsir etmir.`,
  ] },
    ],
  }),
};
