import type { Metadata } from "next";
import { apiGet } from "@/lib/api/client";
import type { FaqItem } from "@/lib/api/types";
import { copy, loadTexts } from "@/lib/texts";
import { loadSolutions } from "@/features/solutions/api";
import { loadPopularCities } from "@/features/cities/api";
import { BusinessLeadSection } from "@/features/business/components/BusinessLeadSection";
import { IntegrationsSection } from "@/features/business/components/IntegrationsSection";
import { HeroBlock } from "@/features/home/components/HeroBlock";
import { CategoriesSection } from "@/features/home/components/CategoriesSection";
import { SocialProofSection } from "@/features/home/components/SocialProofSection";
import { BenefitsSection } from "@/features/home/components/BenefitsSection";
import { DeliveryControlSection } from "@/features/home/components/DeliveryControlSection";
import { RecipientsSection } from "@/features/home/components/RecipientsSection";
import { CashCollectionSection } from "@/features/home/components/CashCollectionSection";
import { MobileAppSection } from "@/features/home/components/MobileAppSection";
import { CourierRecruitmentSection } from "@/features/home/components/CourierRecruitmentSection";
import { PaymentMethodsSection } from "@/features/home/components/PaymentMethodsSection";
import { FaqSection } from "@/features/home/components/FaqSection";
import { CitiesSection } from "@/features/home/components/CitiesSection";
import { BusinessChannelsSection } from "@/features/home/components/BusinessChannelsSection";
import { FAQ, FAQ_MOBILE } from "@/features/home/faq";

/* Figma frames "01 · Ana səhifə" (2:20213, desktop ≥ lg) and "11 · Mobil / Ana səhifə" (2:20276, < lg).
   Each section component notes both node ids. Texts come from the admin (Sayt məzmunu › Səhifə mətnləri). */

// Re-render every 5 min, also when the build ran without the API (the fallback below then gets replaced).
export const revalidate = 300;

export const metadata: Metadata = {
  title: "Kuryer.net — Azərbaycanda kuryer çatdırılması",
  description: "Sənəd, bağlama və yük çatdırılması bütün Azərbaycan üzrə: piyada, moto, avtomobil və yük maşını. Qiyməti onlayn hesablayın.",
};

/** FAQ from the API (edited in the admin), cached 5 min; the bundled copy is used while the API is unreachable (e.g. at build time). */
async function loadFaq() {
  try {
    const items = await apiGet<FaqItem[]>("/faq");
    return {
      items: items.map((f) => ({ q: f.question, a: f.answer })),
      mobile: items.map((f) => ({ q: f.question_short ?? f.question, a: f.answer_short ?? undefined })),
    };
  } catch {
    return { items: FAQ, mobile: FAQ_MOBILE };
  }
}

export default async function Home() {
  const [faq, texts, solutions, cities] = await Promise.all([loadFaq(), loadTexts(), loadSolutions(), loadPopularCities()]);
  const t = copy(texts);
  return (
    <>
      <HeroBlock texts={texts} />
      <CategoriesSection t={t} solutions={solutions} />
      <SocialProofSection t={t} />
      <BusinessLeadSection />
      <BenefitsSection t={t} />
      <DeliveryControlSection t={t} />
      <RecipientsSection t={t} />
      <CashCollectionSection t={t} />
      <MobileAppSection t={t} />
      <IntegrationsSection />
      <CourierRecruitmentSection t={t} />
      <PaymentMethodsSection t={t} />
      <FaqSection t={t} items={faq.items} mobileItems={faq.mobile} />
      <CitiesSection t={t} cities={cities} />
      <BusinessChannelsSection t={t} />
    </>
  );
}
