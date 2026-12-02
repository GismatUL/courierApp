"use client";
import { useEffect, useId, useRef, useState } from "react";
import clsx from "clsx";
import { MapPin } from "lucide-react";
import type { AddressSuggestion } from "@/lib/api/types";
import { useI18n } from "@/lib/i18n";
import { searchAddresses } from "@/features/addresses/api";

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
 */
export function AddressInput({ value, onChange, className, placeholder, required }: Props) {
  const { lang } = useI18n();
  const listId = useId();
  const [items, setItems] = useState<AddressSuggestion[]>([]);
  const [open, setOpen] = useState(false);
  const [active, setActive] = useState(-1);
  const typed = useRef(false);
  const latest = useRef(0);

  useEffect(() => {
    const q = value.trim();
    if (!typed.current || q.length < 3) {
      setItems([]);
      return;
    }
    const id = ++latest.current;
    const timer = setTimeout(() => {
      searchAddresses(q, lang)
        .then((found) => { if (id === latest.current) { setItems(found); setActive(-1); } })
        .catch(() => { if (id === latest.current) setItems([]); });
    }, 250);
    return () => clearTimeout(timer);
  }, [value, lang]);

  const choose = (s: AddressSuggestion) => {
    typed.current = false;
    setItems([]);
    setOpen(false);
    onChange(s.label, s.id);
  };

  const shown = open && items.length > 0;

  return (
    <div className="relative">
      <input
        role="combobox"
        aria-expanded={shown}
        aria-controls={listId}
        aria-autocomplete="list"
        aria-activedescendant={shown && active >= 0 ? `${listId}-${active}` : undefined}
        autoComplete="off"
        className={className}
        value={value}
        placeholder={placeholder}
        required={required}
        onChange={(e) => { typed.current = true; setOpen(true); onChange(e.target.value); }}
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
      {shown && (
        <ul
          id={listId}
          role="listbox"
          className="absolute -left-[17px] -right-[17px] top-[calc(100%+17px)] z-30 max-h-80 overflow-y-auto rounded-xl border border-line bg-card py-1.5 shadow-[0px_12px_40px_rgba(89,26,31,0.12)]"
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
  );
}
