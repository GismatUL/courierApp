import type { Metadata } from "next";
import { loadTexts } from "@/lib/texts";
import { PricingScreen } from "@/features/pricing/components/PricingScreen";

export const revalidate = 300;

export const metadata: Metadata = {
  title: "Tariflər — Kuryer.net",
  description: "Piyada, moto, avtomobil və yük maşını ilə çatdırılmanın tarifləri: başlanğıc qiymət, km, dayanacaq, gözləmə və çəki.",
};

export default async function PricingPage() {
  return <PricingScreen texts={await loadTexts()} />;
}
