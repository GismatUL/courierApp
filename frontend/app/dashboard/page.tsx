import type { Metadata } from "next";
import { DashboardScreen } from "@/features/dashboard/components/DashboardScreen";

export const metadata: Metadata = { title: "Şəxsi kabinet — Kuryer.net", robots: { index: false, follow: false } };

export default function DashboardPage() {
  return <DashboardScreen />;
}
