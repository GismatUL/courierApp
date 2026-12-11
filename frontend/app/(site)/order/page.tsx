import type { Metadata } from "next";
import { OrderScreen } from "@/features/orders/components/OrderScreen";

export const metadata: Metadata = { title: "Sifariş et — Kuryer.net", description: "Çatdırılma sifarişi: ünvanlar, nəqliyyat, vaxt və ödəniş. Qiymət dərhal hesablanır." };

export default function OrderPage() {
  return <OrderScreen />;
}
