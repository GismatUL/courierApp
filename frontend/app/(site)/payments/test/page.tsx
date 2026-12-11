import type { Metadata } from "next";
import { TestCheckoutScreen } from "@/features/payments/components/TestCheckoutScreen";

export const metadata: Metadata = { title: "Test ödənişi — Kuryer.net", robots: { index: false, follow: false } };

export default function TestCheckoutPage() {
  return <TestCheckoutScreen />;
}
