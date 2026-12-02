"use client";
import type { FormEvent } from "react";
import { useRouter } from "next/navigation";
import { btn } from "@/components/ui/Button";
import { Container } from "@/components/ui/Container";

/** Tracking number form, shown without ?id= or when the number is unknown. */
export function TrackingLookup({ initial, error }: { initial: string; error: string }) {
  const router = useRouter();
  const submit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const value = String(new FormData(e.currentTarget).get("id") ?? "").trim().toUpperCase().replace(/^#/, "");
    if (value) router.push(`/tracking?id=${encodeURIComponent(value)}`);
  };
  return (
    <div className="bg-surface">
      <Container className="flex justify-center py-16 lg:py-24">
        <form onSubmit={submit} className="flex w-full max-w-[520px] flex-col gap-5 rounded-3xl bg-card p-6 leading-[1.4]">
          <h1 className="text-[28px] font-bold text-ink">Sifarişi izlə</h1>
          <p className="text-[15px] text-muted">Sifariş nömrəsini daxil edin (məs. KN7X4K2QPA). Nömrə sifariş təsdiqində və kabinetinizdədir.</p>
          <input name="id" defaultValue={initial} required maxLength={11} autoCapitalize="characters" aria-label="Sifariş nömrəsi" placeholder="KN…"
            className="rounded-2xl bg-surface p-4 font-mono text-lg font-semibold uppercase tracking-wider text-ink outline-none" />
          {error && <p role="alert" className="text-sm font-semibold text-brand-500">{error}</p>}
          <button type="submit" className={btn("accent", "lg", "w-full")}>İzlə</button>
        </form>
      </Container>
    </div>
  );
}
