import type { Metadata } from "next";
import { loadTexts } from "@/lib/texts";
import { CourierScreen } from "@/features/courier/components/CourierScreen";

export const revalidate = 300;

export const metadata: Metadata = {
  title: "Kuryer ol — Kuryer.net",
  description: "Piyada, avtomobil və ya yük maşını ilə kuryer ol: sərbəst qrafik, gündəlik qazanc, 10 dəqiqəyə onlayn qeydiyyat.",
};

export default async function CourierPage() {
  return <CourierScreen texts={await loadTexts()} />;
}
