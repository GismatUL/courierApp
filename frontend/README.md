# Kuryer.net — Courier delivery frontend (Next.js)

Next.js 14 (App Router) + TypeScript + Tailwind CSS frontend for an on-demand courier platform in Azerbaijan, built pixel-perfect from the Figma design (Inter; brand red `#C72127`). Desktop follows the 1440 frames, below 1024px the 390 mobile frames. Pages live in the `app/(site)` route group (site header/footer); `/dashboard` and `/design-system` have their own layout.

## Run
```bash
npm install      # or pnpm install
npm run dev      # http://localhost:3000
npm run build && npm start
```

## Structure
Follows `ai-engineering/rules/frontend.md`. Imports go `app → features → components → lib`, always through `@/`, and there are no barrel files.

```
app/                     routes only: page.tsx renders a feature's <Name>Screen (or, for server pages, loads data and composes sections)
components/ui/           design-system primitives — Button, Card, Container, PageHero, BoxField, StatusBadge, Chevron, Section (Band/Eyebrow/H2), Responsive (Mob/Desk), Faq, BakuMap, Illustrations
components/layout/       site shell — Header, Footer, Logo, CityPicker, SiteChrome, ThemeToggle
features/<feature>/      auth, business, cities, courier, dashboard, home, legal, orders, payments, pricing, solutions, tracking
  components/            the feature's UI, including its route's <Name>Screen
  api.ts, quote.ts, …    its API calls, hooks and helpers
lib/api/client.ts        the HTTP client (CSRF cookie, errors, pagination, downloads)
lib/api/types.ts         API contract types (mirror backend resources)
lib/                     i18n, format (azn/num), places (city list), usePlaces (live list from GET /cities), site (contacts + outside links), slug
```

## Pages
| Route | Screen |
|---|---|
| `/` | Homepage (hero + price calculator, categories, logo marquee, business lead form, tracking, app, integrations, FAQ, cities) |
| `/order` | Order creation — vehicle, fast/scheduled, multi-stop route with autocomplete, parcel, extras, payment, promo, sticky price summary (price sheet on mobile) |
| `/tracking` | Live tracking — map, ETA, courier card, status timeline, proof of delivery |
| `/dashboard` | Client dashboard — orders + filters, addresses, balance/invoices, API keys, team, notifications |
| `/business` | For business landing — terms, volume pricing, cases, lead form |
| `/courier`, `/courier/signup` | Courier landing with earnings calculator, sign-up form |
| `/pricing` | Tariff cards per vehicle |
| `/login`, `/login/verify` | Phone login + SMS OTP, account type selection |
| `/register` | Sign-up (Fərdi / Biznes) — SMS code, the account is created on `/login/verify` |
| `/contacts` | Support, business and courier contacts, messengers, app, company details, lead form |
| `/for-legals` | Legal entities: contract steps, invoices and documents, payment by transfer |
| `/integrations`, `/developers` | Ways to connect; business API reference (keys, quote, orders, cancel, tracking, statuses, errors) |
| `/cities`, `/cities/[slug]` | All active cities (`GET /cities`); one landing page per city (`GET /cities/{slug}`: delivery time, vehicles, nearby places; calculator) |
| `/solutions`, `/solutions/[slug]` | Industry pages (online shops, clothes, restaurants, documents, groceries, flowers, pharmacy, furniture) — `GET /solutions` |
| `/terms`, `/privacy`, `/consent` | Legal texts from `GET /legal/{slug}` (templates — have them checked by a lawyer) |
| `/design-system` | Tokens and components |

Dark mode (Figma frame 14 colors): the ☾/☀ toggle in the header switches it and remembers the choice; until then it follows the OS setting.  Language switcher AZ/RU/EN covers header + hero (`lib/i18n.tsx`); the rest of the copy is Azerbaijani — move it into the dictionary or `next-intl` when you add full translations.

## Backend API
`lib/api/client.ts` (types in `lib/api/types.ts`) talks to the Laravel API in `backend/` (`NEXT_PUBLIC_API_URL`, default `http://localhost:8010/api/v1`; see `.env.example`). Wired so far:
- Homepage FAQ ← `GET /faq` (re-rendered every 5 min; falls back to `features/home/faq.ts` when the API is down).
- Business lead form (`LeadForm`) → `POST /business-leads`.
- Courier sign-up: cities ← `GET /cities`, form → `POST /courier-applications` (sends an SMS code), then `/login/verify` confirms the phone (`/courier-applications/verify`, `/resend`).
- Login: phone + password → `POST /auth/login`; "SMS kodu ilə" / "Şifrəni unutmusunuz?" → `POST /auth/otp`, then `/login/verify` → `POST /auth/otp/verify` (signs in, or creates the account with the chosen Fərdi/Biznes type). The "Kuryer" tab only points couriers to the app. The SMS screen reads its flow from `sessionStorage` (`saveSmsFlow`).
- Dashboard: `GET /me` (signed out → `/login`), saved addresses (`/addresses`), notification settings (`PUT /me/notifications`), sign-out, the order table (`GET /orders` with period/status/search, pagination, cancel via `POST /orders/{id}/cancel`) the today / this-month metrics (`GET /orders/stats`) and a Profil section (`features/dashboard/components/ProfilePanel.tsx`: name and email via `PATCH /me`, set or change the password via `PUT /me/password`; not in the Figma frame). Sections follow `me.abilities` (team role). Business admins get API keys (`/api-keys`, the full key shown once) and the team (`/team`: invite by phone with a role, change role, remove) — `features/dashboard/components/BusinessPanels.tsx`; admins and finance members see monthly statements (`/invoices`) with a printable page `/dashboard/invoices/[number]` ("Çap et / PDF"). Balance (`features/dashboard/components/WalletPanel.tsx`): `GET /wallet` (balance + last movements), "Balansı artır" → `POST /wallet/top-up` → card checkout; unpaid card orders get "Ödə" (`payOrder()` in `features/payments/api.ts` → `POST /orders/{id}/pay`). CSV export (`GET /orders/export`), "Təkrarla" (copies a past order into `/order` via `features/orders/orderDraft.ts`) and address editing work too.
- Order form → `POST /orders` with an `Idempotency-Key` (one per filled-in form). Signed out: the form is kept in `sessionStorage` (`order-draft`), the visitor signs in and comes back to `/order` (`afterLogin()` in `features/auth/session.ts`). Payment: cash (to the courier), balance (debited when placed; refused if too low) or card (the browser goes on to the checkout; a courier is assigned after payment). The card provider is a placeholder: its checkout is `/payments/test` ("TEST ÖDƏNİŞİ", success / decline buttons, no money moves) until a real gateway is chosen. Cancelled paid orders are refunded to the balance.
- Tracking: `/tracking?id=KN…` ← `GET /track/{id}` (polls every 15 s while a courier has the order; without `id` it shows a lookup form). Owners also get contacts, the price, the delivery photo (`/orders/{id}/proof`) and the rating form (`POST /orders/{id}/rating`). Dashboard tracking ids and the order confirmation link here. The map is still the schematic `BakuMap` and the ETA an estimate (no courier GPS yet).
- Addresses: the calculator and the order forms use `features/addresses/components/AddressInput` (suggestions from `GET /places?q=`, 250 ms debounce, from 3 characters, keyboard combobox). Choosing one stores its `id` as the point's `placeId`, sent as `stops[].place_id`; typing clears it and the server then locates the text itself.
- Prices: only the API calculates them. The calculator and the order page call `POST /quote` (`features/pricing/quote.ts` `useQuote`, debounced 300 ms; empty addresses are quoted as the design's sample route); promo codes are checked there and the reason is shown when one does not apply. `/pricing` reads `GET /tariffs` (falls back to `VEHICLES` in `features/pricing/vehicles.ts`, which otherwise only holds labels, capacities and max weight).

- Order options (as on dostavista.ru): three timing modes — `fast`, `exact` (the pickup's time window is required) and `scheduled` (4-hour interval, discounted); quick picks for contents and weight; `fragile` / `oversize` flags on the order and `contactless` per drop-off (refused where cash is collected). Copy lives in `features/orders/orderOptions.ts`.
- Site content (re-read every 5 min; the bundled copy is shown only while the API can't be reached):
  - page texts ← `GET /texts` (`loadTexts()` / `copy()` in `lib/texts.ts`): every text of the home, business, courier, pricing, contacts, for-legals and integrations pages and the shared lead / integrations blocks, edited in the admin under **Sayt məzmunu › Səhifə mətnləri**. Call sites pass the original copy as fallback (`t.s(key, fallback)`, `t.rows(key, fallback)` for list fields); a text saved empty in the admin is hidden. `components/ui/Lines.tsx` renders a text's line breaks. To add a text: add its key to `backend/app/Modules/Website/Content/site-texts.php` and read it with the same key here;
  - homepage categories ← `GET /solutions`; homepage city links ← the cities marked popular in `GET /cities`;
  - company details and store / messenger / social links ← `GET /site` (`loadSite()` in `lib/site.ts`, loaded by the `(site)` layout and the pages that show them); a link left empty points to `/contacts`;
  - industry pages ← `GET /solutions` (`features/solutions/api.ts`, fallback `solutions.ts`);
  - city pages ← `GET /cities`, `GET /cities/{slug}` (`features/cities/api.ts`, fallback `cities.ts` + `lib/places.ts`); a city or solution added in the admin is rendered on its first visit;
  - terms / privacy / consent ← `GET /legal/{slug}` (`features/legal/api.ts`, fallback `features/legal/fallback.ts`).

Leads, applications, page texts, cities (with their page texts), FAQ, solutions, legal pages, company contacts and links, website accounts, tariffs and promo codes are managed in the admin under **Sayt**. In development SMS codes are written to `backend/storage/logs/laravel.log`.

## Where to plug in the backend
- Distance: the API's placeholder `DistanceProvider` (backend `Pricing` module) still estimates km from the address strings; bind a Google/Yandex/OSRM implementation there.
- The order page reads `GET /tariffs` (`useTariffs()` in `features/pricing/quote.ts`) for the extras' price tags (an extra switched off in the admin is hidden), each vehicle's weight limit and the insured value included in the price; the design copy shows until it loads. Vehicle capacity labels (`VEHICLES[v].capacity`) are still copy.
- `features/home/faq.ts` — FAQ fallback copy; `lib/places.ts` — bundled city list, used until `GET /cities` loads (`usePlaces()` in `lib/usePlaces.ts`, header city picker and `/pricing`).
- `components/ui/BakuMap.tsx` is the schematic Figma map; swap for Google Maps / Mapbox / Leaflet.
- `features/tracking/components/TrackingScreen.tsx` — polls every 15 s; switch to WebSocket (Laravel Reverb) and a real map when the courier app sends positions.
Brand: **Kuryer.net** (domain `kuryer.net`). Prices, metrics, partner names, legal details (company name, VÖEN) and the promo `[CODE]` are still placeholders.
