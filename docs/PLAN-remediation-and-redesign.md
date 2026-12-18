# Plan — Audit Remediation + Catalog Redesign

> Source findings: [PRODUCTION_READINESS_AUDIT.md](PRODUCTION_READINESS_AUDIT.md) (IDs like C1, H3, M5 refer to it).
> Status: **Phase A (architecture) done; Phase B (Printlet integration) built against the published contract; open questions are in `PRINTLET-OPEN-ITEMS.md`.** `[~]` = partly done. Tick boxes as items are completed; add the PR/commit next to each.

## Principles

- Fix what the redesign will **not** change first; do **not** patch code the redesign replaces.
- One finding per change, each with a test that fails before the fix and passes after.
- Money-affecting changes ship only with ledger tests that actually run (see 0.1).

## Design decisions (agreed)

| # | Question | Decision |
|---|---|---|
| 1 | Who sets artist margin? | **Artist, within admin-defined limits** (floor/ceiling, enforced server-side only) |
| 2 | Source of truth for catalog/prices | **Printlet**. Local catalog mirrors Printlet; retail price derived from Printlet cost (live quote at order time) |
| 3 | Design approval | **Admin approval required** before a design can be sold (rights/content moderation) |
| 4 | Design ↔ products | When uploading a design, the artist **selects which catalog products** it is offered on |

### Target domain model

- **Design** — artist's uploaded artwork; synced to a Printlet artwork; status: `draft → submitted → approved | rejected`; Printlet artwork status `processing → ready`.
- **CatalogProduct / CatalogVariant** — local mirror of Printlet products/variants, incl. cost, print areas, techniques, revisions, availability. Synced on a schedule; retired variants are deactivated, never deleted.
- **Listing** — a Design × CatalogProduct chosen by the artist (+ artist profit within limits). This is what the customer buys. Replaces today's `Product`/`Variant` as the sellable unit.
- **Order / OrderItem** — snapshot of listing, price breakdown (cost, artist profit, platform cut) in integer minor units; references Printlet order.
- Prices: `retail = cost + artist_profit + platform cut`, computed from the catalog cost and snapshotted at order time; limits read from `PricingSetting` server-side only.

---

## Phase 0 — Design-independent fixes (do first)

- [x] **0.1 C1** Fix `$items` undefined in `WalletService::holdOrderEarnings`; stop swallowing observer errors (log + retryable job); fix empty `CustomerFactory`/`OrderFactory` so `WalletMicroLedgerTest` runs and passes
- [x] **0.2 C4** Make Spatie roles the single source of truth; remove `users.role` from `Gate::before`, `EnsureUserIsAdmin`, `isArtist/isCustomer`; migrate existing data; test that "No role" revokes access
- [x] **0.3 H1** Webhook fails closed in every environment (require secret + signature + signed timestamp); stop logging headers
- [x] **0.4 H4** Add `permission:` middleware to `/wallets`; authorize inside every `WalletManager` action; tests for artist/manager denial
- [x] **0.5 H5** Authorize `RoleManager` actions; protect core roles (`admin`, `artist`, `customer`) from rename/delete; block demoting last admin; `#[Locked]` ID props
- [x] **0.6 H7 (part)** Remove Printlet mock fallbacks from non-test code
- [x] **0.7 C2** Whitelist payment methods to `cod` and `instapay` (interim fix; checkout is rewritten in Phase 2)
- [x] **0.8 M2** Single canonical permission list shared by seeder and routes; fix failing `RolePermissionTest`
- [x] **0.9** Repair remaining failing tests so the suite is green (the unrouted Fortify starter-kit pages, their tests and the 2FA/passkey features were removed; Breeze controllers are the auth stack)

## Phase 1 — Order and money foundation

- [x] **1.1 H6/M6** Order state machine (allowed transitions, guards); route all status changes (admin, webhook, poller) through it; scope admin updates by ownership/permission
- [x] **1.2 H2** `printlet_events` table with unique `event_id`; queued idempotent processor; forward-only transitions; one shared mapping for webhook and poller
- [x] **1.3 H2** Schedule the poller; store its cursor in the DB (not the cache)
- [x] **1.4 H6** Printlet cancel endpoint support; admin cancel calls Printlet
- [x] **1.5 H3** Payouts only from matured holds, tied to specific ledger rows; unique constraint on `(wallet_id, reference_type, reference_id, category)`; re-check status under lock in cancel
- [x] **1.6 H3** Clawback path for cancellation/return after payout; platform fee booked only for paid orders
- [x] **1.7 M5** Singleton platform wallet constraint; unique `orders.printlet_order_id` (done). CHECK constraints on balances are not added: SQLite cannot add them to existing tables, and `pending_balance` may legitimately go negative after a clawback
- [x] **1.8 H8** Soft deletes for orders/products/users; `restrictOnDelete` on financial FKs; block account deletion with money or open orders
- [ ] **1.9 M4** Money as integer minor units across wallet, orders, pricing
- [x] **1.10 M1** Revenue report filtered to paid/delivered orders with date range
- [ ] **1.11 M9** Production infrastructure: MySQL/Postgres, Redis queue/cache, `after_commit => true`, scheduler, production env template; convert closure routes so `route:cache` works

## Phase 2 — Redesign (replaces C3, C5, M3, H7 checkout, catalog sync)

### 2A Catalog
- [x] **2.1** Migrations + models: `catalog_products`, `catalog_variants`, `catalog_print_areas`, `catalog_techniques` (revisions, active flag; cost lives on `listing_variants` until the sync/probe phase)
- [x] **2.2** Scheduled catalog sync from Printlet (`/catalog/products`, `/catalog/changes`): updates revisions, deactivates retired variants (costs stay manual until Printlet answers, see PRINTLET-OPEN-ITEMS.md)
- [~] **2.3** Admin view of catalog + sync status/errors

### 2B Designs
- [x] **2.4** `designs` table + model, status workflow, history
- [x] **2.5** Artist upload flow: file validation, upload to Printlet (direct upload intent), poll artwork readiness (queued job)
- [x] **2.6** Artist selects catalog products for the design; sets profit per listing within limits (limits read server-side only, **no client-writable limit fields** — fixes C5)
- [x] **2.7** Admin moderation queue: approve/reject with reason (artwork `ready` gate arrives with the integration phase via `Design::isFulfillable()`)
- [x] **2.8** Printlet preview/mockup per listing for the storefront

### 2C Listings and storefront
- [x] **2.9** `listings` table; price computation service (cost + profit + platform cut, rounding) with invariant test (parts sum to price); reprice on limit/catalog-cost change
- [x] **2.10** Storefront: browse listings, product page with variant selection; migrate/retire legacy `Product`/`Variant` data
- [x] **2.11** Cart refactor to reference listings

### 2D Checkout (fixes C3, H7, M3)
- [x] **2.12** Create local order first (`pending`) with deterministic idempotency key; double-submit safe
- [x] **2.13** Queued job: Printlet quote → compare quote cost against snapshot (block negative margin) → create Printlet order with retries/backoff and timeouts
- [x] **2.14** COD and Instapay stay on hold until payment verified; `payment_status` never set from a fulfillment webhook
- [x] **2.15** Throttle checkout; require verified email
- [x] **2.16** Real customer phone collection (no fake default); phones are stored in E.164 on `customers` and first-time COD phones are verified by WhatsApp code before the order is placed, after which COD is confirmed with Printlet automatically (`VerifyCodOrderJob`)

## Phase 3 — Hardening

- [x] **3.1 M7** API Resources / `$hidden` so review notes and 2FA fields are never serialized
- [x] **3.2 M8** ~~Choose one auth stack~~ (Breeze kept; 2FA/passkeys removed; passwords replaced by emailed sign-in codes) and `MustVerifyEmail` (done); throttles on register/cart/checkout and HSTS + CSP are done; still open: re-adding 2FA for back-office users later
- [ ] **3.3** Low items (legacy `POST /admin/orders` is already removed): customer email sync, remove legacy `POST /admin/orders`, cart clearing on single checkout, approval role-downgrade edge case
- [ ] **3.4** Test coverage: webhook, idempotency, concurrency (on a real DB), Livewire authorization
- [ ] **3.5** Full Blade/XSS review (not covered by the audit)
- [ ] **3.6** Re-run the audit PoCs against the new code; update `PRODUCTION_READINESS_AUDIT.md` with final status

## Audit finding → plan item map

| Finding | Item(s) | Finding | Item(s) |
|---|---|---|---|
| C1 | 0.1 | H6 | 1.1, 1.4 |
| C2 | 0.7, 2.14 | H7 | 0.6, 2.12–2.13 |
| C3 | 2.14 | H8 | 1.8 |
| C4 | 0.2 | M1 | 1.10 |
| C5 | 2.6 | M2 | 0.8 |
| H1 | 0.3 | M3 | 2.9, 2.13 |
| H2 | 1.2, 1.3 | M4 | 1.9 |
| H3 | 1.5, 1.6 | M5 | 1.7 |
| H4 | 0.4 | M6 | 1.1 |
| H5 | 0.5 | M7–M9 | 3.1, 3.2, 1.11 |

## Open items to settle during Phase 2

- Design moderation criteria and rights attestation wording (Printlet requires `rights_attested=true` on artwork creation).
- Platform percent/fixed fee: global only, or per catalog product?
- Migration of existing artists' products/orders to the new model (or cut-over with a clean slate).
- Artwork storage: Printlet-only, or also keep originals locally for dispute handling.
