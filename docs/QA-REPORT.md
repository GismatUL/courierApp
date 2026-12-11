# Kuryer.net — QA report

**Date:** 12 December 2026
**Tested:** the live frontend (http://2.58.65.153/), the live admin (http://2.58.65.153:8010/admin) and the API it uses (`:8010/api/v1`), plus the code on `main` (19a83dd).
**How:** every page of the site and every admin menu item was opened. Internal links were collected from all marketing pages and checked. The public API endpoints were called directly. The calculator was used end to end (address autocomplete → quote). The code was read module by module.

Severity: **P1** breaks a page or a feature for visitors · **P2** wrong or placeholder content, broken detail · **P3** polish / follow-up.
Status: ✅ fixed in this PR · 🟡 partly fixed / needs your input · ⏳ not in this PR.

---

## 1. Bugs

| # | Sev | Where | What happens | Cause | Status |
|---|-----|-------|--------------|-------|--------|
| B1 | P1 | `/cities/{slug}` (every city page: footer, home "Cities" block, `/cities`) | **404 on every city page.** `/cities/baki`, `/cities/gence`… all return 404. | Production `cities` table is empty: deploys only run `migrate`, and the cities are created by `WebsiteSeeder`, which never ran on the server. The site lists cities from its bundled fallback, the API then answers 404 for each one. | ✅ migration seeds cities; frontend falls back to bundled city data when the API list is empty |
| B2 | P1 | Admin › Sayt › Şəhərlər, FAQ, Tariflər; Paket növləri; Geri qaytarma səbəbləri; Valyuta; Vəzifələr / Şöbələr | All empty in the admin. Homepage FAQ and `/pricing` show the bundled copy, so admin edits are impossible. | Same as B1: `WebsiteSeeder`, `PricingSeeder`, `NetworkSeeder`, `CurrencySeeder`, `StaffSeeder` never ran in production. | ✅ one migration runs the idempotent seeders |
| B3 | P2 | `/pricing` | The "Nümunə AZN tarifləri — yayımdan əvvəl təsdiqlənməlidir" note is always shown. The example breakdown (3,00 + 5,5 km × 0,80 + 1,00 = 8,40) is hard-coded and does not follow the tariffs set in the admin. | Hard-coded copy. | ✅ example is calculated from the car tariff; note editable (empty by default) |
| B4 | P2 | `/pricing` example card, home cash-collection card | Amounts are aligned with runs of spaces (`whitespace-pre`), so the columns do not line up (see "5,5 km × 0,80 ₼ 4,40 ₼"). | Spaces instead of a two-column layout. | ✅ rows are flex `justify-between` |
| B5 | P2 | Admin › İdarə Paneli | Five of six cards (Paketlər, Gözləyir, Kuryerdədir, Çatdırılmış, Qaytarılan) always show "—". The intro says modules are "not ready yet", although Parcels and Orders exist. | Values hard-coded to `null` in `Reports\Livewire\Dashboard`. | ✅ real counts from parcels and website orders |
| B6 | P2 | Browser tab title of `/`, `/order`, `/tracking`, `/dashboard`, `/business`, `/courier`, `/courier/signup`, `/pricing`, `/login`, `/register`, `/payments/test` | All show the generic "Kuryer.net — Azərbaycanda kuryer çatdırılması". Bad for SEO and for users with many tabs. | No `metadata` export on these pages. | ✅ per-page titles and descriptions; `/dashboard`, `/payments/test`, `/design-system`, auth pages are `noindex` |
| B7 | P2 | Any unknown URL outside the site layout (e.g. `/help`, `/about`) | Next.js' bare default page "404: This page could not be found." without header, footer or link home. | `not-found.tsx` exists only inside the `(site)` group. | ✅ root `app/not-found.tsx` with the site's 404 |
| B8 | P2 | `/business` hero eyebrow | Reads "Kuryer.net DEYİL — BİZNESİNİZİN BİR HİSSƏSİ" ("Not Kuryer.net — part of your business"). | Copy error. | ✅ "SADƏCƏ KURYER DEYİL — BİZNESİNİZİN BİR HİSSƏSİ" (editable) |
| B9 | P3 | `/design-system` | Internal design-system page is public and indexable. | — | ✅ `noindex` |
| B10 | P3 | Language switch AZ / RU / EN | Only the header and the hero change language; the rest of every page stays Azerbaijani. | Only `lib/i18n.tsx` has translations. | ⏳ needs RU/EN copy (see I7) |
| B11 | P3 | Courier earnings calculator (`/courier`) | Hourly rates per city / vehicle are hard-coded in the component. | — | ✅ editable in the admin (Səhifə mətnləri › Kuryer ol) |

## 2. Unfinished or placeholder content visible on the live site

| # | Where | What | Status |
|---|-------|------|--------|
| P1 | Home › social proof | "50 000+ çatdırılma / ay", "Nümunə göstərici və tərəfdaşlar", invented partner names (ALMA market, kitab.az, BLOOM…) | 🟡 all editable in the admin; **real figures and partners needed from you** |
| P2 | Home › mobile app | "★ 4,9 / 5 · Nümunə reytinq", "Nümunə QR · tətbiq linki ilə əvəz edin", QR image is a placeholder | 🟡 texts editable; QR still a static image until the app is published |
| P3 | `/business` | "Aşağıdakı endirimlər nümunədir", "Nümunə müştəri hekayələri" and invented cases (ALMA market −28%, BLOOM 96%…) | 🟡 editable; real cases needed |
| P4 | `/courier` | "Nümunə: 6 saat × …", "38,50 ₼ · 7 tamamlanmış çatdırılma · nümunə" | 🟡 editable |
| P5 | `/contacts`, footer, legal pages | "VÖEN 0000000000", "Bakı şəhəri, Nizami küçəsi 203 (nümunə ünvan)" | 🟡 fields already exist: Admin › Sayt › Əlaqə və linklər (VÖEN) and Tənzimləmələr › Ümumi (address). **Enter the real values** |
| P6 | App Store / Google Play / Telegram / Instagram / Facebook / TikTok links | Not set, so they point to `/contacts` | 🟡 Admin › Sayt › Əlaqə və linklər |
| P7 | Card payments | `/payments/test` is a fake checkout ("TEST ÖDƏNİŞİ") | ⏳ choose a payment provider |
| P8 | Distance and map | Tracking map is the schematic `BakuMap`; ETA is an estimate; no courier GPS | ⏳ needs the courier app |

## 3. Content that was hard-coded in the frontend (now from the admin)

Before this PR only FAQ, cities, solutions, legal pages, contacts/links and tariffs came from the backend. Everything below was written into React components.

| Page | Hard-coded content | Status |
|------|-------------------|--------|
| Home | Hero badge, title, subtitle, tags; "Siz göndərin" heading; stat + partners; 3 benefits; delivery-control block and its 3 points; recipients SMS block; cash-collection block; mobile-app block; integrations (3 cards); courier recruitment; payment methods; FAQ, cities and business-news headings; business lead block | ✅ Admin › Sayt › Səhifə mətnləri › Ana səhifə |
| Home › categories | 9 category cards duplicated the Solutions list | ✅ built from Sayt › Həllər (+ the "Başqa bir şey?" card) |
| Home › cities | City list hard-coded | ✅ cities marked "Populyar" in Sayt › Şəhərlər |
| `/business` | Hero, "included" list, 3 volume tiers, 3 case studies | ✅ Səhifə mətnləri › Biznes üçün |
| `/courier` | Hero, calculator rates, requirements, payouts block, courier FAQ | ✅ Səhifə mətnləri › Kuryer ol |
| `/pricing` | Hero, note, explainer, tariff FAQ | ✅ Səhifə mətnləri › Tariflər |
| `/contacts` | Hero, the three team cards, messengers and app texts | ✅ Səhifə mətnləri › Əlaqə |
| `/for-legals` | Hero, 4 steps, documents, payment methods | ✅ Səhifə mətnləri › Hüquqi şəxslər |
| `/integrations` | Hero, 4 connection ways, platforms list | ✅ Səhifə mətnləri › İnteqrasiyalar |

Application screens (order form, dashboard, tracking, login) keep their interface labels in code: those are UI strings, not marketing content.

## 4. Verified as working

- Address autocomplete (`GET /places`) and the price quote (`POST /quote`) — 5,56 ₼ for a car route in Baku.
- All 30 admin menu pages answer 200; no server errors.
- `/solutions/*`, `/terms`, `/privacy`, `/consent`, `/developers`, `/integrations`, `/for-legals`, `/contacts` render from the API.
- `GET /site`, `/solutions`, `/legal/{slug}` return the admin data.
- Tracking an unknown id returns a clean 404 JSON.

## 5. Not covered / could not be tested here

- **Backend tests could not be run in this environment** (the lock file needs PHP ≥ 8.4 and PostGIS; the sandbox has PHP 8.3 and no PostGIS). This PR adds a GitHub Actions workflow (`tests.yml`) that runs the PHPUnit suite on PHP 8.5 with PostGIS and builds the frontend on every pull request — check its result on the PR.
- Ordering as a signed-in customer, card checkout, team invitations and API keys were not exercised on production (they create real records and send SMS).
- Mobile layouts were checked in code, not on devices.

## 6. Recommended next steps

1. Merge, let the deploy run (it migrates → the admin is filled), then replace the placeholders in section 2 with real data.
2. Decide on the payment provider and the map / distance provider.
3. Add RU / EN copy if the language switch should translate the whole site (texts table can get a `locale` column).
