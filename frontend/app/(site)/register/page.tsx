import type { Metadata } from "next";
import { RegisterScreen } from "@/features/auth/components/RegisterScreen";

export const metadata: Metadata = { title: "Qeydiyyat — Kuryer.net", description: "Fərdi və ya biznes hesabı yaradın." };

export default function RegisterPage() {
  return <RegisterScreen />;
}
