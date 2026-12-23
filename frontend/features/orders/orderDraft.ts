import type { Order } from "@/lib/api/types";

/** sessionStorage key of an order form waiting to be restored on /order (sign-in round trip, "Təkrarla", the price calculator). */
export const DRAFT_KEY = "order-draft";

/** placeId: id of the chosen address suggestion; cleared when the address is typed. */
export type Point = { address: string; placeId?: string; window: string; name: string; phone: string; notes: string; entry: string; cash: boolean; cashAmount: string; contactless: boolean };
export const emptyPoint = (): Point => ({ address: "", window: "", name: "", phone: "", notes: "", entry: "", cash: false, cashAmount: "", contactless: false });

export type OrderDraft = {
  vehicle: Order["vehicle"]; mode: Order["mode"]; points: Point[]; weight: number; what: string; declared: string;
  /** Optional so drafts saved before these fields existed still load. */
  fragile?: boolean; oversize?: boolean;
  extras: { doorToDoor: boolean; loaders: number; thermalBag: boolean; sms: boolean };
  payment: "cash" | "card" | "balance"; promo: string; appliedPromo: string;
  /** The orderer's number, when not signed in. */
  phone?: string;
};

export function saveDraft(draft: OrderDraft): void {
  try {
    sessionStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
  } catch {}
}

/** Reads and removes the waiting draft. */
export function takeDraft(): OrderDraft | null {
  try {
    const draft = JSON.parse(sessionStorage.getItem(DRAFT_KEY) ?? "null");
    sessionStorage.removeItem(DRAFT_KEY);
    return draft;
  } catch {
    return null;
  }
}

export function clearDraft(): void {
  try {
    sessionStorage.removeItem(DRAFT_KEY);
  } catch {}
}

/** The price calculator's route and vehicle as a new form, with the options the calculator prices (1 kg, fast, no paid extras) so the price stays the same. */
export function draftFromCalculator(vehicle: OrderDraft["vehicle"], stops: Pick<Point, "address" | "placeId">[]): OrderDraft {
  return {
    vehicle, mode: "fast", weight: 1, what: "", declared: "",
    points: stops.map((s) => ({ ...emptyPoint(), ...s })),
    extras: { doorToDoor: false, loaders: 0, thermalBag: false, sms: true },
    payment: "cash", promo: "", appliedPromo: "",
  };
}

/** A past order as a new form: same route, contacts, parcel and extras; time windows and the promo code are not copied. */
export function draftFromOrder(o: Order): OrderDraft {
  const declared = parseFloat(o.declared_value);
  const extras = o.extras ?? {};
  return {
    vehicle: o.vehicle,
    mode: o.mode,
    weight: parseFloat(o.weight) || 1,
    what: o.contents ?? "",
    fragile: !!o.fragile,
    oversize: !!o.oversize,
    declared: declared > 0 ? String(declared) : "",
    extras: { doorToDoor: !!extras.door_to_door, loaders: Number(extras.loaders) || 0, thermalBag: !!extras.thermal_bag, sms: !!extras.sms },
    payment: o.payment_method === "card" || o.payment_method === "balance" ? o.payment_method : "cash",
    promo: "",
    appliedPromo: "",
    points: [...o.stops].sort((a, b) => a.position - b.position).map((s) => {
      const cash = parseFloat(s.cash_amount) || 0;
      return {
        ...emptyPoint(),
        address: s.address, name: s.contact_name ?? "", phone: s.contact_phone ?? "", entry: s.entrance ?? "", notes: s.note ?? "",
        cash: cash > 0, cashAmount: cash > 0 ? String(cash) : "", contactless: !!s.contactless,
      };
    }),
  };
}
