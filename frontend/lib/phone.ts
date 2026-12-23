/** Azerbaijani phone numbers in the forms: shown as "+994 50 123 45 67"; the API accepts that and stores +994XXXXXXXXX. */
const digitsOf = (value: string) => value.replace(/\D+/g, "");

/** The 9 digits after +994, or fewer while typing. "050 123 45 67", "50 123 45 67", "994501234567" and "00994…" all give 501234567. */
export function nationalPhone(value: string): string {
  let d = digitsOf(value).replace(/^0+/, "");
  if (d.startsWith("994") && (value.trim().startsWith("+") || d.length >= 12)) d = d.slice(3).replace(/^0+/, "");
  // A whole number pasted after the prefix that is already in the field.
  if (d.length >= 12 && d.startsWith("994")) d = d.slice(3);
  return d.slice(0, 9);
}

/** "+994 50 123 45 67", as far as it is typed; "" without digits. A number of another country is left as it is (and is not valid). */
export function formatPhone(value: string): string {
  if (isForeign(value)) return `+${digitsOf(value)}`;
  const n = nationalPhone(value);
  return n && ["+994", n.slice(0, 2), n.slice(2, 5), n.slice(5, 7), n.slice(7)].filter(Boolean).join(" ");
}

const isForeign = (value: string) => value.trim().startsWith("+") && !digitsOf(value).startsWith("994") && digitsOf(value).length >= 10;

/** A complete +994 number. */
export const isAzPhone = (value: string) => !isForeign(value) && nationalPhone(value).length === 9;
