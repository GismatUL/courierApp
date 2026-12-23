/** API contract types: mirror the backend resources (backend/, /api/v1). */
export type City = { id: number; name: string; slug: string; region: string; popular: boolean };
export type FaqItem = { id: number; question: string; question_short: string | null; answer: string; answer_short: string | null };
/** GET /cities/{slug}: a city landing page; empty admin fields already replaced by the region's defaults. */
export type CityPageInfo = {
  name: string; slug: string; region: string; neighbours: string[]; delivery_time: string; delivery_note: string; vehicles: string;
};
/** GET /site. A link is null when the admin has not set it. */
export type SiteInfo = {
  phone: string; phone_href: string | null; email: string | null; business_email: string | null; hours: string | null;
  company: string | null; tax_id: string | null; address: string;
  links: Record<"app_store" | "google_play" | "telegram" | "whatsapp" | "instagram" | "facebook" | "tiktok", string | null>;
};
/** GET /solutions, /solutions/{slug}: industry landing pages. */
export type SolutionInfo = {
  slug: string; icon: string; title: string; short: string; lead: string;
  points: { title: string; text: string }[]; vehicle: string; extras: string[]; business: boolean;
};
/** GET /legal/{slug}: terms, privacy, consent — company details already filled in. */
export type LegalPageInfo = {
  slug: string; title: string; lead: string; revised_on: string;
  sections: { anchor: string; title: string; paragraphs: string[] }[];
};
export type AccountType = "individual" | "business";
export type Notifications = { sms: boolean; email: boolean; promo: boolean };
/** on_delivery = cash to the courier; pending = card not paid yet; paid; refunded = returned to the wallet. */
export type PaymentStatus = "on_delivery" | "pending" | "paid" | "refunded";
export type Payment = { id: string; purpose: "top_up" | "order"; order: string | null; amount: string; status: "pending" | "succeeded" | "failed"; failure_reason: string | null; paid_at: string | null };
export type Checkout = { id: string; checkout_url: string };
export type WalletTransaction = { id: number; type: "top_up" | "order" | "refund" | "adjustment"; label: string; amount: string; balance_after: string; note: string | null; created_at: string };
export type WalletInfo = { balance: string; currency: "AZN"; transactions: WalletTransaction[] };

export type TeamRole = "admin" | "operator" | "finance";
export type Ability = "orders.read" | "orders.write" | "addresses" | "team" | "api_keys" | "invoices" | "wallet.read" | "wallet.write";
export type Client = {
  id: number; type: AccountType; name: string | null; phone: string; email: string | null; has_password: boolean; notifications: Notifications; created_at: string;
  /** Set for a team member: the business they act for. */
  business: { id: number; name: string | null } | null;
  role: TeamRole | null; abilities: Ability[];
};
export type TeamMember = { id: number; name: string | null; phone: string; role: TeamRole; role_label: string; is_owner: boolean; last_login_at: string | null };
export type ApiKey = { id: number; name: string; hint: string; last_used_at: string | null; created_at: string; token?: string };
export type InvoiceSummary = { number: string; period: string; orders_count: number; total: string; totals_by_method: Record<string, string>; issued_at: string };
export type Invoice = InvoiceSummary & {
  client: { name: string | null; phone: string; email: string | null };
  orders: { tracking_id: string; delivered_at: string | null; from: string | null; to: string; vehicle: string; payment_method: string; total: string }[];
};
export type Address = {
  id: number; label: string | null; address: string; latitude: number | null; longitude: number | null;
  entrance: string | null; floor: string | null; apartment: string | null; contact_name: string | null; contact_phone: string | null; note: string | null;
};

/** POST /quote — the server is the only place prices are calculated. Money comes as "14.20" strings. */
export type QuoteInput = {
  vehicle: "foot" | "moto" | "car" | "truck";
  /** fast: now · scheduled: 4-hour interval (cheaper) · exact: the courier comes at the given time. */
  mode: "fast" | "scheduled" | "exact";
  /** place_id: id of a chosen suggestion (GET /places); without it the server locates the address text. */
  stops: { address: string; place_id?: string }[];
  weight: number;
  extras?: { door_to_door?: boolean; loaders?: number; thermal_bag?: boolean; sms?: boolean };
  declared_value?: number;
  promo?: string;
};
export type Quote = {
  vehicle: string; distance_km: number; total: string; currency: "AZN";
  /** Weight limit of the tariff that priced it (the zone's, when the address is in a drawn zone). */
  max_kg?: number;
  lines: { code: string; label: string; amount: string }[];
  promo: { code: string; applied: boolean; message: string | null } | null;
};
/** POST /api/v1/route: where each stop is (null = not found) and [lat, lng] along the road (null = unknown). */
export type Route = { stops: ({ lat: number; lng: number } | null)[]; path: [number, number][] | null };
export type Tariffs = {
  vehicles: { vehicle: QuoteInput["vehicle"]; label: string; base: string; per_km: string; per_stop: string; per_wait_min: string; per_kg: string; free_kg: string; max_kg: string }[];
  extras: { code: string; label: string; price: string }[];
  rules: { scheduled_discount_pct: number; insurance_included_value: string; insurance_rate_pct: number };
};

export type OrderStatus = "searching" | "assigned" | "picked_up" | "delivered" | "cancelled";
export type OrderStop = {
  position: number; kind: "pickup" | "dropoff"; address: string; time_window: string | null; contact_name: string | null;
  contact_phone: string | null; entrance: string | null; note: string | null; cash_amount: string;
  /** Drop-off only: leave the parcel at the door. */
  contactless?: boolean;
};
export type Order = {
  tracking_id: string; status: { code: OrderStatus; label: string }; can_cancel: boolean;
  vehicle: QuoteInput["vehicle"]; mode: QuoteInput["mode"]; weight: string; contents: string | null; declared_value: string;
  fragile?: boolean; oversize?: boolean;
  extras: { door_to_door?: boolean; loaders?: number; thermal_bag?: boolean; sms?: boolean };
  distance_km: number; lines: Quote["lines"]; total: string; currency: "AZN"; payment_method: string;
  payment_status: PaymentStatus; can_pay: boolean;
  stops: OrderStop[]; courier: { name: string | null; car_type: string | null } | null; cancel_reason: string | null;
  created_at: string; assigned_at: string | null; picked_up_at: string | null; delivered_at: string | null; cancelled_at: string | null;
};
/** GET /track/{id}: public tracking; contacts, price, proof and rating only for the signed-in owner. */
export type Tracking = {
  tracking_id: string; is_owner: boolean; status: { code: OrderStatus; label: string }; vehicle: Order["vehicle"];
  steps: { code: OrderStatus; label: string; at: string | null; state: "done" | "current" | "upcoming" | "cancelled" }[];
  eta: { minutes: number; at: string } | null;
  stops: (Pick<OrderStop, "position" | "kind" | "address"> & Partial<Omit<OrderStop, "position" | "kind" | "address">>)[];
  courier: { name: string; car_type: string | null; car_number: string | null; phone: string | null; rating: number | null; deliveries: number } | null;
  delivered: { at: string | null; received_by: string | null; has_photo: boolean } | null;
  cancel_reason: string | null; total: string | null; payment_method: string | null; payment_status: PaymentStatus | null; can_pay: boolean;
  rating: { stars: number; comment: string | null } | null; can_rate: boolean;
};
export type OrderStats = { today: number; today_delivered: number; today_open: number; month: number };
export type Page<T> = { data: T[]; meta: { page: number; per_page: number; total: number; last_page: number } };

/** GET /api/v1/places?q= — a real address; send `id` back as the stop's place_id with `label` as its address. */
/** approximate: the typed house number is not on the map, so the point is only somewhere on the street. */
export type AddressSuggestion = { id: string; label: string; title: string; subtitle: string | null; lat: number; lng: number; approximate?: boolean };
