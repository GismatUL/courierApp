import type { Metadata } from "next";
import { InvoiceScreen } from "@/features/dashboard/components/InvoiceScreen";

export const metadata: Metadata = { title: "Hesab-faktura — Kuryer.net", robots: { index: false, follow: false } };

export default function InvoicePage() {
  return <InvoiceScreen />;
}
