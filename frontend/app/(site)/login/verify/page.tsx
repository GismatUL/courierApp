import type { Metadata } from "next";
import { VerifyScreen } from "@/features/auth/components/VerifyScreen";

export const metadata: Metadata = { title: "SMS kodu — Kuryer.net", robots: { index: false, follow: false } };

export default function VerifyPage() {
  return <VerifyScreen />;
}
