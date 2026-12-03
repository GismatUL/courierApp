import { CourierSignupScreen } from "@/features/courier/components/CourierSignupScreen";
import { loadSite } from "@/lib/site";

export const revalidate = 300;

export default async function CourierSignupPage() {
  const { links } = await loadSite();
  return <CourierSignupScreen links={links} />;
}
