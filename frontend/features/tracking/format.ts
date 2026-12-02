import type { OrderStatus } from "@/lib/api/types";
import type { StatusTone } from "@/components/ui/StatusBadge";

export const TONE: Record<OrderStatus, StatusTone> = { searching: "searching", assigned: "onway", picked_up: "onway", delivered: "delivered", cancelled: "cancelled" };
export const PAYMENT: Record<string, string> = { cash: "Nağd", card: "Bank kartı", balance: "Balans" };
export const PAY_STATUS: Record<string, string> = { pending: " · ödənilməyib", paid: " · ödənilib", refunded: " · balansa qaytarılıb" };
export const letter = (i: number) => String.fromCharCode(65 + i);

export const clock = (iso: string | null) =>
  iso ? new Intl.DateTimeFormat("az-AZ", { timeZone: "Asia/Baku", hour: "2-digit", minute: "2-digit", hour12: false }).format(new Date(iso)) : "";
export const dateTime = (iso: string | null) =>
  iso ? new Intl.DateTimeFormat("az-AZ", { timeZone: "Asia/Baku", day: "numeric", month: "long", hour: "2-digit", minute: "2-digit", hour12: false }).format(new Date(iso)) : "";
export const initials = (name: string) => name.split(" ").map((w) => w[0]).slice(0, 2).join("").toUpperCase();
