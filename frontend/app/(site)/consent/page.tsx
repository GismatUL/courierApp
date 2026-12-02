import type { Metadata } from "next";
import { LegalPage, type LegalSection } from "@/features/legal/components/LegalPage";
import { SUPPORT } from "@/lib/site";

export const metadata: Metadata = { title: "Şəxsi məlumatların emalına razılıq — Kuryer.net" };

const SECTIONS: LegalSection[] = [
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
];

export default function ConsentPage() {
  return <LegalPage title="Şəxsi məlumatların emalına razılıq" lead="Saytdakı formaları göndərərkən verdiyiniz razılığın mətni." updated="2 dekabr 2026" sections={SECTIONS} />;
}
