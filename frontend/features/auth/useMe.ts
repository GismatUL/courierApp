"use client";
import { useEffect, useState } from "react";
import { apiGet } from "@/lib/api/client";
import type { Client } from "@/lib/api/types";

let me: Promise<Client | null> | null = null;
const listeners = new Set<() => void>();

function load(): Promise<Client | null> {
  me ??= apiGet<Client>("/me", { revalidate: 0 }).catch(() => null);
  return me;
}

/** The signed-in website account (GET /me), or null for a visitor. Asked once per page load, again after refreshMe(). */
export function useMe(): Client | null {
  const [client, setClient] = useState<Client | null>(null);
  useEffect(() => {
    let live = true;
    const read = () => load().then((c) => live && setClient(c));
    read();
    listeners.add(read);
    return () => { live = false; listeners.delete(read); };
  }, []);
  return client;
}

/** After login or logout (no page reload): the header asks /me again. */
export function refreshMe() {
  me = null;
  listeners.forEach((read) => read());
}
