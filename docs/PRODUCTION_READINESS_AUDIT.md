# Quirka — Production-Readiness Audit

> **Date:** 2026-12-06
> **Scope:** Entire repository (`app/`, `routes/`, `config/`, `database/`, `tests/`, docs). Blade views were only grepped for unescaped output — this is **not** a full XSS/UI audit.
> **Method:** Static review, execution of the existing test suite, and throwaway proof-of-concept (PoC) tests run against an in-memory SQLite DB. The PoC file lives outside the repo at `/tmp/audit/AuditPocTest.php`. No application code was modified.
> **Verdict:** **Not production-ready.** 5 Critical, 8 High, 9 Medium, 6 Low findings.

**Status legend**
- **Confirmed (PoC)** — reproduced by a runtime test.
- **Confirmed (code)** — unambiguous from reading the code/migrations.
- **Needs investigation** — plausible, depends on deployment/runtime state not available to the audit.

---

## 1. Application overview

**Stack:** Laravel 13, Livewire 4 / Flux, Spatie Permission, Fortify + Breeze (both present). Default infrastructure: SQLite for DB, queue, cache and sessions. Currency: EGP.

**Business model:** Artists upload designs; customers buy framed posters; **Printlet** (external print-on-demand API) prints and ships, charging Quirka's merchant wallet at Printlet. Quirka margin = `unit_price − print_cost − artist_profit`, plus a platform percentage and fixed fee.

### 1.1 Modules

| Module | Key files |
|---|---|
| Storefront & cart (session for guests, DB for users) | `ShopController`, `CartController`, `Services/Cart/*` |
| Checkout & Printlet integration | `CheckoutController`, `Services/PrintletApiService` |
| Order lifecycle | `Admin/OrderController`, `AdminOrderController`, `WebhookController`, `Console/Commands/SyncPrintletEvents`, `Observers/OrderObserver` |
| Pricing engine | `Services/Pricing/*`, `PricingSetting`, `ArtistPricingProfile`, reprice jobs/observers |
| Wallet / escrow ledger | `Services/WalletService`, `Wallet`, `WalletTransaction`, `PrintletRemittance`, `Livewire/Admin/WalletManager`, `Livewire/Artist/WalletDashboard` |
| Artist onboarding | `ArtistApplicationService`, policies, `Livewire/Artist/BecomeArtist`, `Livewire/Admin/ArtistApplicationManager` |
| RBAC admin | `Livewire/Admin/RoleManager`, `RoutePermissionSynchronizer`, `EnsureUserIsAdmin` |

### 1.2 Core entities

`User` (string `role` + `role_id` + Spatie roles) → `Customer` → `Order` → `OrderItem`; `Product` → `Variant`; `Wallet` (platform or artist) → `WalletTransaction`; `PrintletRemittance`; `ArtistApplication` → `ArtistApplicationHistory`; `ArtistPricingProfile`; `PricingSetting`; `Cart` → `CartItem`.

### 1.3 Critical workflow — checkout (`CheckoutController::store`)

1. Validate input.
2. Create a Printlet **quote** (`POST /quotes`).
3. Create the Printlet **order** (`POST /orders`) — this commits/charges the merchant wallet at Printlet.
4. Write the local `Order`/`OrderItem` rows in a DB transaction.
5. Clear the cart.

### 1.4 Order status and money flow

Order status is mutated from three uncoordinated places with no state machine: the Printlet webhook, the `printlet:sync-events` poller, and admin endpoints. `OrderObserver` reacts to status changes: on "delivered" it calls `WalletService::holdOrderEarnings`; on "cancelled" it calls `cancelOrderEscrow`.

Delivery is meant to place the artist share into `pending_balance` (escrow). An admin then records a manual payout in the Livewire `WalletManager`. Platform revenue is booked to the platform wallet at delivery.

### 1.5 Async, events, integrations

- **Queued:** order emails (`Mail::queue`), reprice jobs, `ProvisionArtistWalletJob`.
- **Inbound:** `POST /webhooks/printlet` (CSRF-exempt, HMAC-signed).
- **Poller:** `printlet:sync-events` — **never scheduled** (`routes/console.php` has no schedule).
- **Outbound:** Printlet REST API (quotes, orders, COD verification, events, catalog). Instapay is a manual bank-transfer flow with no API.

### 1.6 Authentication & authorization

- Four overlapping sources of truth for roles: `users.role`, `users.role_id`, Spatie roles, and `Gate::before`.
- Route middleware `EnsureUserIsAdmin` + `permission:<route-name>`.
- Controller-level `can()` checks; policies only for artist applications and products (products policy appears unused by controllers).
- Livewire components mostly have no in-component authorization.

### 1.7 What is done well

- Artist application module: row locking, a unique `active_user_id` index for single active application, history table, reviewer/self-review guards, `Gate::authorize`.
- Order-detail and confirmation pages check ownership.
- Cart operations lock rows and clamp quantities.
- Price calculation is done in integer piastres.

---

## 2. Findings

### Critical

#### C1. Artist earnings and platform revenue are never recorded
- **Status:** Confirmed (PoC: `poc6a`)
- **Location:** `app/Services/WalletService.php:43` (closure `use` list) and `:81` (`$items->count()`); swallowed at `app/Observers/OrderObserver.php:47-52`.
- **Cause:** The closure is declared `use ($artistId, $order, $totalArtistCut, $holdUntil, $holdingDays)` but line 81 references `$items`, which is not captured. PHP raises `Undefined variable $items`, Laravel converts it to `ErrorException`, the transaction rolls back, and the observer catches `\Throwable` and writes only a log line. The exception also aborts the later platform-fee block.
- **Reproduction:** Create an order with an item where `artist_profit > 0`, then `$order->update(['status' => 'completed'])`. Result: 0 `wallet_transactions`, artist `pending_balance = 0`, platform wallet balance `0`.
- **Business impact:** The entire escrow/payout feature silently does nothing. Artists are never credited; platform revenue is never booked; no alert is raised. This also means the downstream payout and cancellation logic (H3) has never run against real data.
- **Why it was not caught:** `WalletMicroLedgerTest` errors before reaching this code because `CustomerFactory::definition()` is empty.
- **Fix:** Add `$items` to the `use (...)` list. Stop swallowing the exception — move the hold into a queued, retryable job dispatched after commit (or a reconcilable ledger step) and alert on failure. Fix the factories so the ledger tests actually run.

#### C2. A customer can choose `prepaid` and receive goods free
- **Status:** Confirmed (PoC: `poc1`)
- **Location:** `app/Http/Controllers/CheckoutController.php:86` (validation `in:prepaid,cod,cash_on_delivery,instapay`), `:165-172` (Printlet payload), `:213-216` (`'prepaid' => 'paid'`).
- **Reproduction:** `POST /checkout` with `payment_method=prepaid` (the UI only offers COD/Instapay, but the server accepts it). The local order becomes `payment_status=paid`, `status=processing`; Printlet receives `end_customer_payment.method = prepaid`.
- **Business impact:** Per the Printlet API docs, a prepaid order commits against Quirka's merchant wallet immediately. The customer pays nothing; Quirka pays for production and shipping, and the order is marked paid.
- **Fix:** Whitelist only `cod` and `instapay`. Derive the Printlet payment method server-side; never accept a client-chosen "prepaid".

#### C3. Instapay orders are produced and shipped before the transfer is verified
- **Status:** Confirmed (code)
- **Location:** `CheckoutController.php:165-172` (non-COD orders are sent to Printlet as `prepaid` at checkout; local status only `pending_payment`); `app/Http/Controllers/WebhookController.php:147` and `app/Console/Commands/SyncPrintletEvents.php:124` (`order.accepted` → `payment_status = 'paid'`).
- **Reproduction:** Place an Instapay order and never transfer money. Printlet accepts the prepaid order (committing Quirka's wallet); the `order.accepted` webhook then flips the local order to `paid`.
- **Business impact:** An attacker or careless customer can place unlimited Instapay orders without paying; Quirka funds each. Checkout has no throttle.
- **Fix:** Hold the Printlet order until payment is verified (as COD already does). Never derive `payment_status` from a fulfillment webhook; change it only on explicit admin verification. Add a throttle on checkout.

#### C4. Permission revocation does not work — "No role" leaves the user an admin
- **Status:** Confirmed (PoC: `poc3`)
- **Location:** `app/Models/User.php:53-54` (`else { $user->syncRoles([]); }` — leaves `role` untouched); `app/Livewire/Admin/RoleManager.php:296-304`; consumers `app/Providers/AppServiceProvider.php:54-56` (`Gate::before`) and `app/Http/Middleware/EnsureUserIsAdmin.php:19-30`.
- **Reproduction:** For an admin, call `updateUserRole($id, null)`. Afterwards `role_id = NULL`, `role = 'admin'`, `hasRole('admin') = false`, but `can('anything') = true`.
- **Business impact:** Removing an admin's role does not remove their access. Four overlapping role sources make this class of bug easy to reintroduce.
- **Fix:** Use a single source of truth (Spatie only); remove `users.role` from authorization decisions and migrate existing data.

#### C5. Artist profit limits can be bypassed from the browser
- **Status:** Confirmed (PoC: `poc4`)
- **Location:** `app/Livewire/Artist/PricingSettings.php:15-23` (public `floor`/`ceiling`), `:52-55` (validation uses `$this->floor` / `$this->ceiling`).
- **Cause:** Public Livewire properties are client-writable, and `save()` validates against them.
- **Reproduction:** Set `floor=-1000`, `ceiling=100000`, then save `min=5000`, `max=9000` (admin ceiling is 200). The profile saves with no errors.
- **Business impact:** An artist controls their retail prices outside admin limits. A negative minimum can price items below cost, and saving dispatches reprice jobs across all of the artist's products.
- **Fix:** Mark these properties `#[Locked]`, or read limits from `PricingSetting` inside `save()` and never from component state.

---

### High

#### H1. Webhook authentication fails open; replay protection is partial
- **Status:** Confirmed (PoC: `poc7`)
- **Location:** `WebhookController.php:98-100` (no secret → allow if `isLocal()`), `:107-110` (no signature → allow if `isLocal()`), `:113-127` (timestamp check skipped when header absent; timestamp not part of the signed content), `:24-27` (logs all headers incl. signature).
- **Reproduction:** With a secret configured, an unsigned `order.delivered` request returns 401 under `APP_ENV=testing` but **200 under `APP_ENV=local`** and marks the order completed. `.env.example` ships `APP_ENV=local`.
- **Business impact:** Anyone can forge order events (mark delivered → triggers escrow, cancel orders, flip payment state) on any deployment that inherited `local`.
- **Fix:** Fail closed in all environments; require a configured secret and valid signature. Sign `timestamp.body` and require the timestamp. Stop logging headers.

#### H2. Webhook/event idempotency and ordering are broken
- **Status:** Confirmed (PoC: `poc7`, `poc8`)
- **Location:** `WebhookController.php:49-58` (dedup key written before lookup/processing), `:143-172` (no transition guard); duplicate mapping at `SyncPrintletEvents.php:122-137`; cursor at `:51` stored in the cache.
- **Reproduction:** (a) Send an event for an order whose local row is not yet saved → "not found" 200 → retry returns "already processed"; the event is lost permanently. (b) After `delivered`, a late `order.in_production` regresses the order status.
- **Business impact:** Lost or reordered events leave orders in wrong states; this race is realistic because the Printlet order is created before the local row exists (H7). `cache:clear` wipes the poll cursor and replays history, regressing statuses further. The poller is never scheduled.
- **Fix:** Persist events in a table with a unique `event_id`. Process them in an idempotent queued job with forward-only transitions. Share one mapping between webhook and poller. Schedule the poller and store its cursor in the database.

#### H3. Wallet payout/cancel semantics leave the ledger wrong
- **Status:** Confirmed (PoC: `poc6`, assuming holds exist — see C1)
- **Location:** `WalletService.php:141-208` (payout), `:156` (balance check only), `:169-181` (clears all pending holds), `:213-251` (cancel), `:215-219` (holds read outside the lock), `:226` (`max(0, …)`).
- **Findings:**
  - Payout ignores `hold_until`: a payout was accepted while the hold was 14 days from maturing.
  - Payout marks **every** pending hold cleared even for a partial amount (the UI never passes `orderIds`).
  - A later cancel finds no pending hold, so the unpaid remainder of a cancelled order stays claimable — the PoC paid it out.
  - `cancelOrderEscrow` does not re-check hold status inside the transaction. A webhook and poller handling the same cancel can double-decrement `pending_balance`; `max(0,…)` hides it.
  - Platform fee is booked at delivery regardless of `payment_status` (COD cash is not yet collected).
- **Business impact:** Artists can be overpaid, funds for cancelled orders can be paid out, and the ledger cannot be reconciled.
- **Fix:** Pay out only matured holds and tie each payout to specific ledger rows. Add a unique constraint on `(wallet_id, reference_type, reference_id, category)`. Re-check status under lock. Add a clawback path for post-payout cancellations/returns.

#### H4. Missing authorization on the wallet/payout admin
- **Status:** Confirmed (PoC: `poc2`)
- **Location:** `routes/web.php:84` (`/wallets` has no `permission:` middleware); `app/Livewire/Admin/WalletManager.php:50-80` (`openTransferModal`), `:82-107` (`submitManualTransfer`), `:109-133` (`submitPrintletRemittance`) — no authorization in any action.
- **Reproduction:** `EnsureUserIsAdmin` passes any user with e.g. `products.view`, which the seeded artist role has. With that role, `/wallets` returned 200; the artist read another artist's IBAN via `openTransferModal` and recorded a 500 EGP payout against their wallet.
- **Business impact:** Any artist or manager can view payout details of all artists and mark payouts as paid.
- **Fix:** Add a `permission:` middleware to the route and authorize inside every Livewire action (Livewire's persistent middleware only re-applies `Authenticate`/`Authorize`, not Spatie's `permission:`).

#### H5. `RoleManager` has no in-component authorization or safeguards
- **Status:** Confirmed (code) that no checks exist; exploitation requires page access or a stale snapshot.
- **Location:** `app/Livewire/Admin/RoleManager.php` — `saveRole` (`:101-137`, renaming at `:118-121`), `saveRolePermissions` (`:215-226`), `updateUserRole` (`:296-304`).
- **Risks:** The `admin` role can be renamed, silently breaking `hasRole('admin')` for every admin. Anyone who can load the page can grant themselves admin. The last admin can be demoted. `roleIdBeingEdited` and `selectedPermissions` are client-writable.
- **Fix:** Per-action permission checks; make core roles (`admin`, `artist`, `customer`) immutable; `#[Locked]` the ID properties; prevent demoting the last admin.

#### H6. Admin status update has no state machine or ownership scope
- **Status:** Confirmed (PoC: `poc9`)
- **Location:** `app/Http/Controllers/Admin/OrderController.php:48-57`.
- **Reproduction:** An artist granted `orders.update-status` cancelled another artist's order (HTTP 200).
- **Business impact:** Any status can move to any status. Setting `delivered` triggers escrow for unpaid or cancelled orders. Setting `cancelled` never cancels at Printlet (the client has no cancel method), so goods are still produced.
- **Fix:** Introduce an order state machine with allowed transitions, scope updates to authorized orders, and call Printlet's cancel endpoint.

#### H7. Fabricated Printlet responses and unsafe external calls
- **Status:** Confirmed (code; PoC `poc1b` for double-submit)
- **Location:** `app/Services/PrintletApiService.php` — mock fallbacks at `:78-90` (quote), `:126-133` (order), `:176-186` (COD verify) and the catalog/events methods; random idempotency keys at `:62` and `:109`; HTTP client with no timeout/retry at `:35-40`. `CheckoutController.php:184` (Printlet order) happens before `:196` (local transaction).
- **Findings:**
  - On a 401 under `isLocal()`, fake successes are returned; `PRINTLET_MOCK_FALLBACK` defaults to `true`. A deployment with `APP_ENV=local` and a lapsed key would "succeed" at checkout with fake Printlet orders never produced.
  - Idempotency keys are random per call, so retries are never deduplicated. A double-submit creates two local and two Printlet orders.
  - A DB failure after the Printlet call leaves an orphan, already-charged Printlet order.
- **Fix:** Remove mock fallbacks from non-test code. Create the local order first (status `pending`) with a deterministic idempotency key, then call Printlet from a queued job with retries/backoff. Throttle checkout.

#### H8. Hard deletes destroy the financial record
- **Status:** Confirmed (PoC: `poc5`; migrations)
- **Location:** `database/migrations/2026_08_19_170321_create_order_items_table.php:17` (`product_id … cascadeOnDelete`); `app/Http/Controllers/Admin/ProductController.php:212` (`destroy`); `app/Http/Controllers/ProfileController.php:43` (`destroy`); `database/migrations/2026_08_19_175009_add_role_to_users_and_user_id_to_customers.php:16` (`customers.user_id` cascade) and `orders.customer_id` cascade; `wallets.user_id` cascade.
- **Impact:** Deleting a product erases sold line items (the order survives with a total and no items), removing the basis for wallet calculations and reports. Deleting a user cascades to customer → orders → items and, for artists, their wallet and ledger.
- **Fix:** Soft deletes, `restrictOnDelete`, and block deletion when money or open orders exist.

---

### Medium

| # | Finding | Location | Status | Fix |
|---|---|---|---|---|
| M1 | **Revenue report is wrong:** aggregates all order items incl. cancelled/unpaid; no status/date filter. | `Admin/RevenueReportController::index` (from `:13`) | Confirmed (code) | Filter to delivered/paid orders; add date range. |
| M2 | **Seeded permissions don't match route permissions** (`products.view`/`orders.view` seeded vs `products.list`/`orders.list` etc. on routes). Four `RolePermissionTest` tests fail with 403; seeded artist/manager roles can't reach their own pages unless hand-edited. | `database/seeders/RolesAndPermissionsSeeder.php`, `routes/web.php`, `RoutePermissionSynchronizer` | Confirmed (tests); prod mapping needs investigation | Generate permissions from one canonical list; add a test asserting seeded roles reach their pages. |
| M3 | **Price/breakdown drift and unverified margin:** `unit_price` comes from stored `variant.price` but the breakdown is recomputed from current settings; if reprice jobs lag (database queue) they don't sum. Printlet quote cost is never compared to local `print_cost`; missing costs default to 100. | `CheckoutController.php:144`, `:232-281` (default `:245`), `RepriceAllVariantsCommand`, `SyncPrintletPosterCatalog` | Confirmed (code) | Snapshot price and breakdown atomically; assert the sum invariant; compare against the quote total and block negative margin. |
| M4 | **Floats for money** (`float` casts on decimal columns, `float` Livewire props). | `WalletService`, `CheckoutController`, `WalletManager` | Confirmed (code) | Integer minor units or a money library. |
| M5 | **Duplicate platform wallets / missing constraints:** `Wallet::platform()` is `firstOrCreate` on `user_id = NULL` and the unique index allows multiple NULLs; `orders.printlet_order_id` not unique; no CHECK on balances; `lockForUpdate` is a no-op on SQLite. | `app/Models/Wallet.php:45-56`, wallets/orders migrations | Confirmed (code) | Singleton constraint for the platform wallet, unique `printlet_order_id`, CHECK constraints, production RDBMS. |
| M6 | **Payment-state side effects:** `verifyInstapay` has no state guard (can resurrect a cancelled order to `processing`, regress `shipped`, re-send the email, never informs Printlet); the observer returns early when `payment_status` changes, skipping delivery/cancel logic for combined updates. | `AdminOrderController.php:108-137`; `OrderObserver.php:29-33` | Confirmed (code) | State guards; remove early returns; idempotent transitions. |
| M7 | **Internal data exposed:** `ArtistApplicationController` returns the full model to the applicant (incl. `review_notes`, `rejection_reason`, `reviewed_by`); admin JSON serializes full `User` models (2FA columns not in `$hidden`). | `ArtistApplicationController.php:16-27`, `:30-46`; `User.php:25-28` | Confirmed (code) | API Resources / `$hidden`. |
| M8 | **Auth hardening gaps:** no `MustVerifyEmail`; checkout doesn't require verified email; no throttle on register/cart/checkout; Breeze and Fortify coexist; 2FA/passkeys configured but `User` lacks the Fortify trait (`hasEnabledTwoFactorAuthentication()` undefined → security pages error); no HSTS/CSP. | `User.php`, `routes/web.php`, `config/fortify.php`, `SecurityHeaders.php` | Confirmed (tests/code) | Pick one auth stack, wire 2FA, verify email before checkout, add throttles and headers. |
| M9 | **Operational blockers:** `route:cache` will fail (closure routes at `routes/web.php:31-34` and the `/products`, `/orders`, `/customers` closures); SQLite as DB/queue/cache/session; queued mail with `after_commit => false` can run before the order commits; `APP_ENV=local`/`APP_DEBUG=true` defaults; dedup keys and cursor live in the `database` cache store that `cache:clear` wipes. | `routes/web.php`, `config/queue.php:44-73`, `.env.example` | Confirmed (code) | Convert closures to controllers/`Route::view`; production DB/queue/cache; `after_commit => true`; production env template. |

### Low

- Customer email is not synced when a user changes their account email; notifications may go to the old address (`ProfileController::update`, `Customer`).
- Phone defaults to a fake number (`CheckoutController.php:81` → `'0000000000'`; view pre-fills `'01000000000'`); couriers get an unusable number.
- `POST /admin/orders` (`routes/web.php:73`) is a legacy endpoint open to any authenticated customer; builds orders from `product.price` with unvalidated `customizations`.
- A single-variant checkout clears the whole cart (`CheckoutController.php:287`).
- Approving an application calls `assignSingleRole('artist')`, which would downgrade an applicant who became admin in the meantime (`ArtistApplicationService::approve`).
- Catalog sync writes variants for every local product, never updates revision numbers, and never retires removed variants (`SyncPrintletPosterCatalog`).

---

## 3. Test and quality state

- Suite: 103 tests — 83 pass, **6 fail, 14 error**.
- Wallet-ledger tests error on the empty `CustomerFactory` (so C1 was never exercised).
- `CheckoutTest` contains a test bug (enum vs string assertion) and references unregistered route names (`admin.orders.verify-instapay`, `home`, `login.store`, `security.edit`).
- No tests exist for the webhook, idempotency/concurrency, or the Livewire components' authorization.

## 4. Not verified

- Production DB contents (real role-to-permission mapping).
- Printlet's behavior on duplicate `merchant_order_id`.
- True concurrency behavior (only SQLite in-memory was available; row locks are no-ops there).
- Livewire stale-snapshot behavior after permission revocation.
- Full Blade/XSS coverage.

## 5. Suggested remediation order (not started)

1. **Stop-the-bleeding:** C2, C3, H1, H7, C1 — whitelist payment methods, gate Printlet on verified payment, fail-closed webhook, remove mock fallbacks, fix the `$items` bug.
2. **Authorization:** C4, C5, H4, H5, H6 — single role source of truth, `#[Locked]` properties, permissions on `/wallets`, action-level checks, order state machine.
3. **Ledger and integration integrity:** H2, H3, H8, M5 — event table, idempotent processing, payouts tied to matured holds, soft deletes, DB constraints.
4. **Hardening:** M-series — money as integers, throttling, email verification, 2FA wiring, scheduler, production infrastructure.

## 6. PoC reference

`/tmp/audit/AuditPocTest.php` (outside the repo) contains: `poc1` (prepaid), `poc1b` (double-submit), `poc2` (wallet authz), `poc3` (role revocation), `poc4` (limit tampering), `poc5` (cascade delete), `poc6`/`poc6a` (ledger), `poc7` (webhook auth/regression), `poc8` (dedup burn), `poc9` (order-status authz). Run with:

```
vendor/bin/phpunit --do-not-cache-result /tmp/audit/AuditPocTest.php
```

Note: running tests writes to the git-ignored `storage/logs/laravel.log`.
