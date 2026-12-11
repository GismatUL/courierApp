import type { Metadata } from "next";
import { CourierSignupScreen } from "@/features/courier/components/CourierSignupScreen";
import { loadSite } from "@/lib/site";

export const metadata: Metadata = { title: "Kuryer qeydiyyatı — Kuryer.net", description: "Kuryer kimi onlayn qeydiyyat: şəhər, nəqliyyat və telefon nömrəsi." };

export const revalidate = 300;

export default async function CourierSignupPage() {
  const { links } = await loadSite();
  return <CourierSignupScreen links={links} />;
}
