import type { Metadata } from "next";
import { TrackingScreen } from "@/features/tracking/components/TrackingScreen";

export const metadata: Metadata = { title: "Sifarişi izlə — Kuryer.net", description: "İzləmə nömrəsi ilə sifarişin statusunu və kuryerin vəziyyətini görün." };

export default function TrackingPage() {
  return <TrackingScreen />;
}
