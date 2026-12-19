"use client";
import { useEffect, useId, useRef, useState } from "react";
import clsx from "clsx";
import { Loader2, LocateFixed, MapPin, SearchX } from "lucide-react";
import type { AddressSuggestion } from "@/lib/api/types";
import { useI18n } from "@/lib/i18n";
import { pinAddress, searchAddresses } from "@/features/addresses/api";
import { MapPicker } from "@/features/addresses/components/MapPicker";

type Props = {
  value: string;
  /** Typing clears the place id; choosing a suggestion sets its label and id (sent as stops[].place_id). */
  onChange: (address: string, placeId?: string) => void;
  className?: string;
  placeholder?: string;
  required?: boolean;
};

/**
 * Address field with suggestions while typing (GET /api/v1/places, 250 ms after the last key, from 3 characters).
 * Meant for the inside of a BoxField: the list opens under the whole box. Arrow keys, Enter and Escape work as in
 * a combobox; the visitor may also keep their own text, which the server then locates itself.
 * "Xəritədə seç" opens a map to put the pin on the building: the text stays, the price follows the pin. It is
 * offered with a warning when the chosen suggestion's house number is not on the map (the point is approximate).
 */
export function AddressInput({ value, onChange, className, placeholder, required }: Props) {
  const { lang } = useI18n();
  const listId = useId();
  const [items, setItems] = useState<AddressSuggestion[]>([]);
  // idle: nothing to search · loading: waiting for the answer · done / failed: the last search finished
  const [status, setStatus] = useState<"idle" | "loading" | "done" | "failed">("idle");
  const [open, setOpen] = useState(false);
  const [active, setActive] = useState(-1);
  const typed = useRef(false);
  const latest = useRef(0);
  // The chosen suggestion or pin; cleared by typing.
  const [chosen, setChosen] = useState<AddressSuggestion | null>(null);
  const [picking, setPicking] = useState(false);
  const [pinBusy, setPinBusy] = useState(false);
  const [pinError, setPinError] = useState<string | null>(null);

  const pin = (point: { lat: number; lng: number }) => {
    setPinBusy(true);
    setPinError(null);
    pinAddress(point.lat, point.lng, value, lang)
      .then((place) => {
        typed.current = false;
        latest.current++;
        setItems([]);
        setStatus("idle");
        setChosen({ ...place, approximate: false });
        setPicking(false);
        onChange(place.label, place.id);
      })
      .catch((e: unknown) => setPinError(e instanceof Error ? e.message : "Nöqtəni saxlamaq alınmadı."))
      .finally(() => setPinBusy(false));
  };

  useEffect(() => {
    const q = value.trim();
    if (!typed.current || q.length < 3) {
      latest.current++;
      setItems([]);
      setStatus("idle");
      return;
    }
    const id = ++latest.current;
    // Shown at once, so the visitor knows suggestions are coming while the debounce and the request run.
    setStatus("loading");
    const timer = setTimeout(() => {
      searchAddresses(q, lang)
        .then((found) => { if (id === latest.current) { setItems(found); setActive(-1); setStatus("done"); } })
        .catch(() => { if (id === latest.current) { setItems([]); setStatus("failed"); } });
    }, 250);
    return () => clearTimeout(timer);
  }, [value, lang]);

  const choose = (s: AddressSuggestion) => {
    typed.current = false;
    latest.current++;
    setItems([]);
    setStatus("idle");
    setOpen(false);
    setChosen(s);
    onChange(s.label, s.id);
  };

  const loading = status === "loading";
  const panel = open && status !== "idle";
  const shown = panel && items.length > 0;

  return (
    <div className="relative">
      <input
        role="combobox"
        aria-expanded={shown}
        aria-controls={listId}
        aria-autocomplete="list"
        aria-busy={loading}
        aria-activedescendant={shown && active >= 0 ? `${listId}-${active}` : undefined}
        autoComplete="off"
        className={clsx(className, "pr-14")}
        value={value}
        placeholder={placeholder}
        required={required}
        onChange={(e) => { typed.current = true; setChosen(null); setOpen(true); onChange(e.target.value); }}
        onFocus={() => setOpen(true)}
        onBlur={() => setOpen(false)}
        onKeyDown={(e) => {
          if (!shown) return;
          if (e.key === "ArrowDown") {
            e.preventDefault();
            setActive((a) => (a + 1) % items.length);
          } else if (e.key === "ArrowUp") {
            e.preventDefault();
            setActive((a) => (a <= 0 ? items.length - 1 : a - 1));
          } else if (e.key === "Enter" && active >= 0 && active < items.length) {
            e.preventDefault();
            choose(items[active]);
          } else if (e.key === "Escape") {
            setOpen(false);
          }
        }}
      />
      {loading && (
        <Loader2 aria-hidden className="absolute right-8 top-1/2 size-[18px] -translate-y-1/2 animate-spin text-brand-500" strokeWidth={2.25} />
      )}
      <button
        type="button"
        onClick={() => { setPinError(null); setPicking(true); }}
        title="Xəritədə seç"
        aria-label="Ünvanı xəritədə seç"
        className="absolute right-0 top-1/2 -translate-y-1/2 rounded-lg p-1 text-muted hover:bg-surface hover:text-brand-500"
      >
        <LocateFixed className="size-[18px]" strokeWidth={2} />
      </button>
      {chosen?.approximate && (
        <p role="status" className="mt-2 text-[13px] font-medium leading-[1.4] text-amber-700">
          Bu ev nömrəsi xəritədə yoxdur — nöqtə küçə üzrə təxminidir.{" "}
          <button type="button" className="font-semibold underline" onClick={() => { setPinError(null); setPicking(true); }}>Binanı xəritədə seçin</button>
        </p>
      )}
      {picking && (
        <MapPicker
          start={chosen ? { lat: chosen.lat, lng: chosen.lng } : null}
          address={value}
          busy={pinBusy}
          error={pinError}
          onConfirm={pin}
          onClose={() => setPicking(false)}
        />
      )}
      {panel && (
        <div className="absolute -left-[17px] -right-[17px] top-[calc(100%+17px)] z-30 overflow-hidden rounded-xl border border-line bg-card shadow-[0px_12px_40px_rgba(89,26,31,0.12)]">
          {items.length === 0 && (
            <p role="status" className="flex items-center gap-3 px-4 py-3.5 text-sm font-medium leading-[1.4] text-muted">
              {loading ? (
                <><Loader2 aria-hidden className="size-4 shrink-0 animate-spin text-brand-500" strokeWidth={2.25} />Ünvanlar axtarılır…</>
              ) : status === "failed" ? (
                <><MapPin aria-hidden className="size-4 shrink-0" strokeWidth={1.75} />Ünvanları yükləmək alınmadı — yazdığınız ünvan qəbul olunacaq.</>
              ) : (
                <><SearchX aria-hidden className="size-4 shrink-0" strokeWidth={1.75} />Uyğun ünvan tapılmadı — küçəni və ev nömrəsini yoxlayın və ya yazdığınız kimi saxlayın.</>
              )}
            </p>
          )}
          {shown && (
            <ul
              id={listId}
              role="listbox"
              className={clsx("max-h-80 overflow-y-auto py-1.5 transition-opacity", loading && "opacity-60")}
            >
              {items.map((s, i) => (
                <li
                  key={s.id}
                  id={`${listId}-${i}`}
                  role="option"
                  aria-selected={i === active}
                  // mousedown, not click: keeps the input focused until the choice is made
                  onMouseDown={(e) => { e.preventDefault(); choose(s); }}
                  onMouseEnter={() => setActive(i)}
                  className={clsx("flex cursor-pointer items-start gap-3 px-4 py-2.5", i === active && "bg-surface")}
                >
                  <MapPin aria-hidden className="mt-0.5 size-4 shrink-0 text-muted" strokeWidth={1.75} />
                  <span className="flex min-w-0 flex-col leading-[1.4]">
                    <span className="truncate text-[15px] font-semibold text-ink">{s.title}</span>
                    {s.subtitle && <span className="truncate text-[13px] font-normal text-muted">{s.subtitle}</span>}
                  </span>
                </li>
              ))}
            </ul>
          )}
        </div>
      )}
    </div>
  );
}
