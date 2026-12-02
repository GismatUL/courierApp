import type { Metadata } from "next";
import { LegalPage, type LegalSection } from "@/features/legal/components/LegalPage";
import { SUPPORT } from "@/lib/site";

export const metadata: Metadata = { title: "Məxfilik siyasəti — Kuryer.net" };

const SECTIONS: LegalSection[] = [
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
];

export default function PrivacyPage() {
  return <LegalPage title="Məxfilik siyasəti" lead="Hansı məlumatları topladığımız, nə üçün istifadə etdiyimiz və necə qoruduğumuz." updated="2 dekabr 2026" sections={SECTIONS} />;
}
