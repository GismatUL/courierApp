import type { Metadata } from "next";
import { LoginScreen } from "@/features/auth/components/LoginScreen";

export const metadata: Metadata = { title: "Daxil ol — Kuryer.net", robots: { index: false, follow: false } };

export default function LoginPage() {
  return <LoginScreen />;
}
