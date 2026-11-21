"use client";
import { useEffect, useRef, useState } from "react";
import { apiPost, errorText, type Quote, type QuoteInput } from "./api";
import type { Lang } from "./i18n";

/**
 * Live price from POST /api/v1/quote, re-requested 300 ms after the input stops changing.
 * Keeps showing the last price while a new one loads; answers to outdated inputs are dropped.
 * `input` null = nothing to price yet.
 */
export function useQuote(input: QuoteInput | null, lang: Lang) {
  const [quote, setQuote] = useState<Quote | null>(null);
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);
  const latest = useRef(0);
  const key = input ? JSON.stringify(input) : "";

  useEffect(() => {
    if (!key) return;
    const id = ++latest.current;
    setLoading(true);
    const timer = setTimeout(() => {
      apiPost<Quote>("/quote", JSON.parse(key), lang)
        .then((q) => { if (id === latest.current) { setQuote(q); setError(""); } })
        .catch((e) => { if (id === latest.current) setError(errorText(e, lang)); })
        .finally(() => { if (id === latest.current) setLoading(false); });
    }, 300);
    return () => clearTimeout(timer);
  }, [key, lang]);

  return { quote, error, loading };
}

/** "14.20" → 14.2 for the azn()/num() formatters. */
export const amount = (v: string | undefined) => (v ? parseFloat(v) : 0);
