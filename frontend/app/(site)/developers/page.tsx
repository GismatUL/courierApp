import Link from "next/link";
import type { Metadata } from "next";
import { Card } from "@/components/ui/Card";
import { PageHero } from "@/components/ui/PageHero";
import { Container } from "@/components/ui/Container";
import { LinkButton } from "@/components/ui/Button";
import { API_URL } from "@/lib/api/client";

export const metadata: Metadata = { title: "API sənədləri — Kuryer.net", description: "Sifarişləri öz sisteminizdən yaradın, statusları izləyin: Kuryer.net REST API." };

/* Business API reference. Endpoints, fields and rules mirror backend/app/Modules/{Orders,Pricing}; keep in sync. */

type Endpoint = { id: string; method: "GET" | "POST"; path: string; title: string; auth: boolean; text: string; params?: [string, string][]; example?: string; response?: string };

const ORDER_BODY = `{
  "vehicle": "car",              // foot | moto | car | truck
  "mode": "fast",                // fast | exact | scheduled
  "weight": 3,                   // kq
  "contents": "Sənədlər",
  "declared_value": 50,
  "fragile": false,
  "oversize": false,
  "payment_method": "balance",   // cash | card | balance
  "extras": { "door_to_door": true, "sms": true, "thermal_bag": false, "loaders": 0 },
  "promo": null,
  "stops": [
    { "address": "Nizami küç. 203, Bakı", "contact_name": "Anbar", "contact_phone": "+994501234567",
      "time_window": "Bu gün, 15:00" },
    { "address": "Mərkəzi Bulvar küç. 5, Ağ Şəhər", "contact_name": "Aysel", "contact_phone": "+994557654321",
      "entrance": "2-ci giriş, mənzil 12", "note": "Zəng edin", "cash_amount": 25, "contactless": false }
  ]
}`;

const ORDER_RESPONSE = `{
  "data": {
    "tracking_id": "KN7X4K2QPA",
    "status": { "code": "searching", "label": "Kuryer axtarılır" },
    "can_cancel": true,
    "mode": "fast",
    "distance_km": 5.5,
    "lines": [{ "code": "base", "label": "Başlanğıc tarif", "amount": "3.00" }, …],
    "total": "8.40",
    "currency": "AZN",
    "payment_method": "balance",
    "payment_status": "paid",
    "stops": [ … ],
    "courier": null,
    "created_at": "2026-12-02T14:05:11+04:00"
  }
}`;

const ENDPOINTS: Endpoint[] = [
  { id: "tariffs", method: "GET", path: "/tariffs", title: "Tariflər", auth: false, text: "Hər nəqliyyat üzrə qiymətlər, əlavə xidmətlər və sığorta qaydaları." },
  {
    id: "quote", method: "POST", path: "/quote", title: "Qiymətin hesablanması", auth: false,
    text: "Sifarişin qiymətini onu yaratmadan hesablayır. Gövdə sifarişlə eynidir; kontaktlar və ödəniş üsulu tələb olunmur.",
    example: `curl -X POST ${API_URL}/quote \\\n  -H "Content-Type: application/json" -H "Accept: application/json" \\\n  -d '{"vehicle":"car","mode":"fast","weight":3,"stops":[{"address":"Nizami küç. 203"},{"address":"Ağ Şəhər"}]}'`,
  },
  {
    id: "create", method: "POST", path: "/orders", title: "Sifariş yaratmaq", auth: true,
    text: "Qiymət serverdə hesablanır və sifarişdə sabitlənir. Hər çatdırılma nöqtəsində alıcının telefonu mütləqdir; «exact» rejimində götürülmə vaxtı (stops[0].time_window) tələb olunur. Təkrar göndərmədə ikinci sifariş yaranmasın deyə Idempotency-Key başlığı göndərin.",
    params: [["Idempotency-Key", "Başlıq, ixtiyari. Eyni açarla təkrar sorğu eyni sifarişi qaytarır."]],
    example: `curl -X POST ${API_URL}/orders \\\n  -H "Authorization: Bearer kn_…" -H "Idempotency-Key: 5f0c…" \\\n  -H "Content-Type: application/json" -H "Accept: application/json" \\\n  -d @order.json`,
    response: ORDER_RESPONSE,
  },
  {
    id: "list", method: "GET", path: "/orders", title: "Sifarişlərin siyahısı", auth: true, text: "Ən yenilər birinci, səhifələrlə.",
    params: [["status", "searching | assigned | picked_up | delivered | cancelled"], ["period", "today | week | month"], ["search", "Sifariş nömrəsi, ünvan və ya telefon"], ["page, per_page", "Səhifə və ölçüsü (1–50, standart 10)"]],
  },
  { id: "show", method: "GET", path: "/orders/{tracking_id}", title: "Sifariş", auth: true, text: "Bir sifarişin bütün məlumatları: marşrut, qiymət sətirləri, status, kuryer." },
  {
    id: "cancel", method: "POST", path: "/orders/{tracking_id}/cancel", title: "Ləğv etmək", auth: true,
    text: "Kuryer bağlamanı götürənə qədər mümkündür (can_cancel: true). Ödənilmiş məbləğ balansa qaytarılır.", params: [["reason", "Səbəb, ixtiyari, 500 simvola qədər"]],
  },
  { id: "track", method: "GET", path: "/track/{tracking_id}", title: "İzləmə", auth: false, text: "Statuslar, təxmini çatma vaxtı və kuryer. Açarsız sorğuda kontaktlar və qiymət göstərilmir — alıcı ilə paylaşmaq üçün təhlükəsizdir." },
];

const STATUSES: [string, string][] = [
  ["searching", "Kuryer axtarılır"], ["assigned", "Kuryer təyin edildi, götürülmə nöqtəsinə gedir"], ["picked_up", "Bağlama kuryerdədir, yoldadır"], ["delivered", "Çatdırılıb"], ["cancelled", "Ləğv edilib"],
];

const Code = ({ children }: { children: string }) => (
  <pre className="overflow-x-auto rounded-2xl bg-night p-5 text-[13px] leading-[1.6] text-[#E4ECF7]"><code>{children}</code></pre>
);

export default function DevelopersPage() {
  return (
    <>
      <PageHero
        crumbs={[["Ana səhifə", "/"], ["İnteqrasiyalar", "/integrations"], ["API sənədləri"]]}
        eyebrow="REST API · JSON · v1"
        title={<>Sifarişləri öz sisteminizdən<br />yaradın və izləyin.</>}
        lead="Qiyməti hesablayın, sifariş verin, statusları alın. Eyni qiymətlər və eyni imkanlar — saytdakı kimi."
      >
        <div className="flex flex-wrap gap-3">
          <LinkButton href="/dashboard" variant="accent" size="lg">API açarı al&nbsp;&nbsp;↗</LinkButton>
          <LinkButton href="/contacts#lead" variant="soft" size="lg">Texniki dəstək</LinkButton>
        </div>
      </PageHero>

      <section className="bg-card">
        <Container className="flex flex-col gap-10 py-10 leading-[1.5] lg:flex-row lg:items-start lg:gap-14 lg:py-16">
          <nav aria-label="Bölmələr" className="flex flex-col gap-2 rounded-3xl bg-surface p-6 text-sm lg:sticky lg:top-[118px] lg:w-[300px] lg:shrink-0">
            <a href="#start" className="font-semibold text-ink hover:text-link">Başlanğıc</a>
            {ENDPOINTS.map((e) => (
              <a key={e.id} href={`#${e.id}`} className="flex gap-2 text-muted hover:text-link">
                <span className="w-10 font-mono text-[11px] font-bold text-link">{e.method}</span>{e.title}
              </a>
            ))}
            <a href="#statuses" className="font-semibold text-ink hover:text-link">Statuslar</a>
            <a href="#errors" className="font-semibold text-ink hover:text-link">Xətalar və limitlər</a>
          </nav>

          <div className="flex min-w-0 flex-1 flex-col gap-12">
            <article id="start" className="flex scroll-mt-[118px] flex-col gap-4">
              <h2 className="text-[28px] font-bold text-ink">Başlanğıc</h2>
              <p className="text-[15px] text-ink">
                1. <Link href="/register" className="text-link">Biznes hesabı</Link> yaradın. 2. Kabinetin «API açarları» bölməsində açar yaradın — tam açar (<code>kn_…</code>) yalnız bir dəfə göstərilir.
                3. Hər sorğuda <code>Authorization: Bearer &lt;açar&gt;</code> və <code>Accept: application/json</code> başlıqlarını göndərin.
              </p>
              <Card><p className="text-[15px] text-ink">Əsas ünvan: <code className="font-semibold">{API_URL}</code></p><p className="text-sm text-muted">Vaxtlar ISO-8601, Asia/Baku. Məbləğlər sətir kimi, AZN: <code>&quot;14.20&quot;</code>. Dil: <code>Accept-Language: az | ru | en</code>.</p></Card>
              <h3 className="text-xl font-bold text-ink">Sifarişin gövdəsi</h3>
              <Code>{ORDER_BODY}</Code>
            </article>

            {ENDPOINTS.map((e) => (
              <article key={e.id} id={e.id} className="flex scroll-mt-[118px] flex-col gap-4 border-t border-line pt-10">
                <h2 className="text-2xl font-bold text-ink">{e.title}</h2>
                <p className="flex flex-wrap items-center gap-3 font-mono text-[15px]">
                  <span className="rounded-lg bg-brand-surface px-2 py-1 text-xs font-bold text-link">{e.method}</span>
                  <span className="text-ink">{e.path}</span>
                  <span className="font-sans text-xs text-muted">{e.auth ? "API açarı tələb olunur" : "Açarsız"}</span>
                </p>
                <p className="text-[15px] text-ink">{e.text}</p>
                {e.params && (
                  <dl className="grid gap-2 text-sm sm:grid-cols-[180px_1fr]">
                    {e.params.map(([k, v]) => (
                      <div key={k} className="contents"><dt className="font-mono font-semibold text-ink">{k}</dt><dd className="text-muted">{v}</dd></div>
                    ))}
                  </dl>
                )}
                {e.example && <Code>{e.example}</Code>}
                {e.response && <Code>{e.response}</Code>}
              </article>
            ))}

            <article id="statuses" className="flex scroll-mt-[118px] flex-col gap-4 border-t border-line pt-10">
              <h2 className="text-2xl font-bold text-ink">Statuslar</h2>
              <dl className="grid gap-2 text-sm sm:grid-cols-[180px_1fr]">
                {STATUSES.map(([k, v]) => <div key={k} className="contents"><dt className="font-mono font-semibold text-ink">{k}</dt><dd className="text-muted">{v}</dd></div>)}
              </dl>
              <p className="text-sm text-muted">Statusları yeniləmək üçün sifarişi və ya /track sorğusunu dövri olaraq oxuyun (ən çox 15 saniyədə bir).</p>
            </article>

            <article id="errors" className="flex scroll-mt-[118px] flex-col gap-4 border-t border-line pt-10">
              <h2 className="text-2xl font-bold text-ink">Xətalar və limitlər</h2>
              <dl className="grid gap-2 text-sm sm:grid-cols-[180px_1fr]">
                {([["401", "Açar yoxdur və ya etibarsızdır"], ["403", "Bu əməliyyata icazə yoxdur"], ["404", "Sifariş tapılmadı (və ya sizə aid deyil)"], ["422", "Yoxlama xətası: errors obyektində sahə üzrə mesajlar"], ["429", "Sorğu limiti aşılıb — Retry-After başlığı qədər gözləyin"]] as const).map(([k, v]) => (
                  <div key={k} className="contents"><dt className="font-mono font-semibold text-ink">{k}</dt><dd className="text-muted">{v}</dd></div>
                ))}
              </dl>
              <Code>{`{\n  "message": "Alıcının telefonu mütləq doldurulmalıdır.",\n  "errors": { "stops.1.contact_phone": ["Alıcının telefonu mütləq doldurulmalıdır."] }\n}`}</Code>
            </article>
          </div>
        </Container>
      </section>
    </>
  );
}
