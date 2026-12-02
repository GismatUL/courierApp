import { apiGet } from "@/lib/api/client";
import type { FaqItem } from "@/lib/api/types";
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
   Each section component notes both node ids. */

// Re-render every 5 min, also when the build ran without the API (the fallback below then gets replaced).
export const revalidate = 300;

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
  const faq = await loadFaq();
  return (
    <>
      <HeroBlock />
      <CategoriesSection />
      <SocialProofSection />
      <BusinessLeadSection />
      <BenefitsSection />
      <DeliveryControlSection />
      <RecipientsSection />
      <CashCollectionSection />
      <MobileAppSection />
      <IntegrationsSection />
      <CourierRecruitmentSection />
      <PaymentMethodsSection />
      <FaqSection items={faq.items} mobileItems={faq.mobile} />
      <CitiesSection />
      <BusinessChannelsSection />
    </>
  );
}
