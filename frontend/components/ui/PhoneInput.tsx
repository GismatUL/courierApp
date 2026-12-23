"use client";
import { useEffect, useLayoutEffect, useRef, useState, type InputHTMLAttributes } from "react";
import { formatPhone, isAzPhone, nationalPhone } from "@/lib/phone";

type Props = Omit<InputHTMLAttributes<HTMLInputElement>, "value" | "defaultValue" | "onChange" | "type"> & {
  /** With onChange: controlled. Without: the form reads it by `name`. */
  value?: string;
  onChange?: (phone: string) => void;
};

const PREFIX = "+994 ";
const digits = (s: string) => s.replace(/\D+/g, "").length;

/**
 * Phone field that writes +994 itself and spaces the number while typing ("+994 50 123 45 67"). Also takes 050…, 50…
 * and pasted numbers. An unfinished number stops the form from being sent, also in an optional field.
 */
export function PhoneInput({ value, onChange, required, onFocus, onBlur, ...rest }: Props) {
  const ref = useRef<HTMLInputElement>(null);
  const [own, setOwn] = useState("");
  const [focused, setFocused] = useState(false);
  // Digits left of the caret after an edit: formatting must not throw the caret to the end.
  const caret = useRef<number | null>(null);
  // For visitors who type the prefix that is already there: what is left of "994" after a typed "+", and the digits
  // typed past a full field that began with 994 ("99 450 12 34" + "567" was meant as 994 50 123 45 67).
  const skip = useRef("");
  const overflow = useRef("");
  const [, redraw] = useState(0);
  const phone = formatPhone(value ?? own);
  const shown = phone || (focused ? PREFIX : "");

  useLayoutEffect(() => {
    const el = ref.current;
    if (!el || caret.current === null) return;
    let at = 0;
    for (let seen = 0; at < shown.length && seen < caret.current; at++) if (/\d/.test(shown[at])) seen++;
    if (caret.current >= digits(shown)) at = shown.length;
    at = Math.max(at, Math.min(PREFIX.length, shown.length));
    caret.current = null;
    el.setSelectionRange(at, at);
  });

  useEffect(() => {
    ref.current?.setCustomValidity((phone || required) && !isAzPhone(phone) ? "Nömrəni tam yazın: +994 50 123 45 67" : "");
  }, [phone, required]);

  const edit = (raw: string, position: number) => {
    const before = nationalPhone(phone);
    const typed = raw.replace(/\D+/g, "");
    // Deleting inside "+994" keeps the number.
    const prefixCut = before !== "" && raw.startsWith("+") && typed.length < before.length + 3 && typed.length >= before.length && typed.endsWith(before);
    let next = prefixCut ? phone : formatPhone(raw);

    if (raw.trimEnd().endsWith("+") && nationalPhone(raw) === "") {
      skip.current = "994";
      next = "";
    } else if (skip.current) {
      const own = before === "" && nationalPhone(raw) === skip.current[0];
      skip.current = own ? skip.current.slice(1) : "";
      if (own) next = "";
    }

    const extra = before.length === 9 && before.startsWith("994") && raw.startsWith(shown) ? raw.slice(shown.length) : "";
    overflow.current = /^\d$/.test(extra) ? overflow.current + extra : "";
    if (overflow.current.length === 3) {
      next = formatPhone(before.slice(3) + overflow.current);
      overflow.current = "";
    }

    // A number typed without the prefix gets it in front: those three digits move the caret too.
    const added = Math.max(0, digits(next) - typed.length);
    caret.current = position >= raw.length ? Infinity : digits(raw.slice(0, position)) + (raw.startsWith("+994") ? 0 : added);
    if (value === undefined) setOwn(next);
    onChange?.(next);
    redraw((n) => n + 1); // puts the text back when the number itself did not change
  };

  return (
    <input
      inputMode="tel"
      autoComplete="tel"
      placeholder="+994 50 123 45 67"
      {...rest}
      ref={ref}
      type="tel"
      required={required}
      value={shown}
      onChange={(e) => edit(e.target.value, e.target.selectionStart ?? e.target.value.length)}
      onFocus={(e) => { setFocused(true); onFocus?.(e); }}
      onBlur={(e) => { setFocused(false); onBlur?.(e); }}
    />
  );
}
