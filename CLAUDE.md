# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Quirka is a print-on-demand storefront (Egypt, EGP) built on Laravel 13 + Livewire 4 + Flux, with Spatie `laravel-permission` for RBAC and passwordless email-code sign-in. Artists upload **Designs**; each design is offered on many **catalog products** (posters, apparel, mugs, …) as **Listings**, printed and shipped by **Printlet** (external fulfillment API v1). Admins/managers run the catalog mirror, design moderation, orders, pricing limits, artist applications and an escrow wallet ledger.

## Commands

```bash
composer setup            # install, .env, key, migrate, npm install + build
composer dev              # php artisan dev (server + vite etc.)
composer test             # config:clear → pint --test → phpstan → php artisan test  (what CI runs via ci:check)
composer lint             # pint --parallel (auto-fix)
composer types:check      # phpstan analyse (larastan, see phpstan.neon)
php artisan test --filter=WalletMicroLedgerTest          # single test class
php artisan test tests/Feature/Wallet                    # a directory
php artisan test --filter='test_method_name'             # single method
npm run dev / npm run build                              # Vite (port 5173, strictPort)
```

Tests use PHPUnit (not Pest), in-memory SQLite, `QUEUE_CONNECTION=sync`, array mail. Tests never reach Printlet: `Http::preventStrayRequests()` is on in `tests/TestCase.php`, and Printlet is faked with `Tests\Support\RecordingPrintletClient` (or `Http::fake` for `HttpPrintletClient`).

Domain artisan commands: `printlet:sync-catalog [--changes]`, `printlet:sync-events [--reset-cursor]`, `pricing:reprice-all`, `permissions:sync-routes`. The Printlet syncs are scheduled in `routes/console.php` (only once a key is set); cron must run `schedule:run` and a queue worker must be running.

## Architecture

### Authorization (recently reworked — be careful here)
- **`App\Support\PermissionRegistry` is the single source of truth** for permission names, their groups, and default role→permission maps (`manager`, `artist`, `customer`; `admin` gets everything). Route `permission:` middleware, `can()` checks, `RolesAndPermissionsSeeder` and `RoutePermissionSynchronizer` must only use names from it — `PermissionRegistryTest` enforces this. Adding a permission means adding it to the registry first.
- Old route-name permissions (`products.index`, `orders.list`, …) were folded into canonical names (`products.view`, …) via `legacyRenames()` + the `rename_route_permissions_to_canonical_names` migration. Don't reintroduce route-name-as-permission.
- Spatie roles are the only role source; the `users.role` column was dropped. `Gate::before` in `AppServiceProvider` grants admins everything. `EnsureUserIsAdmin` gates the back-office route group by "any back-office permission", and each route adds its own `permission:` middleware.
- Livewire admin components (`RoleManager`, `WalletManager`) must authorize **inside every action**, not just at the route.

### Sign-in and phone verification
- **No passwords.** `routes/auth.php` + `Auth\AuthenticatedSessionController`: email → six-digit code emailed by `Services\Auth\EmailLogin` (`LoginCode` mail) → session; entering a code also verifies the email (`verified` middleware). `EmailLogin::linkFor()` makes a signed single-use sign-in link (24 h), sent in the order-confirmation email to accounts that never signed in. Codes are hashed, short-lived and attempt-capped in `one_time_codes` (`Services\Auth\OneTimeCodes`); sends are throttled. Fortify is installed but registers no routes or features (`Fortify::ignoreRoutes()`).
- **WhatsApp is only for COD phone verification.** `Contracts\WhatsAppClient` → `MetaWhatsAppClient` (Meta Cloud API authentication template) when `WHATSAPP_*` is set, else `UnavailableWhatsAppClient` (then first-time COD is refused, never skipped). Tests use `Tests\Support\RecordingWhatsAppClient`. All other customer messages are email.
- Phones are Egyptian mobiles normalized to E.164 by `Support\EgyptianPhone`; `customers.phone` + `phone_verified_at` record a proven number.

### Domain model: Design → Listing → ListingVariant
- `Design` (artist upload; original on the private `local` disk, web preview on `public`; status `draft → submitted → approved | rejected` via `DesignService`, with `design_status_histories`). `Design::isFulfillable()` requires Printlet-validated artwork when `PRINTLET_REQUIRE_READY_ARTWORK` is on.
- `CatalogProduct` / `CatalogVariant` / `CatalogPrintArea` / `CatalogTechnique` mirror Printlet's catalog (opaque string ids, revisions). Admin enables products for sale in `Livewire/Admin/CatalogManager`; synced by `printlet:sync-catalog` (admins can also edit labels and enable products).
- `Listing` = Design × CatalogProduct, with `ListingPrintArea` (area + technique + catalog placement preset only) and one `ListingVariant` per catalog variant (print cost, price breakdown). `ListingService::create` enforces catalog-provided areas/presets and profit limits server-side. `Listing::isLive()` = design approved + product enabled + a purchasable variant.
- Admin enters `print_cost` per listing variant in `Livewire/Admin/ListingCosts` (`cost_source=manual`); probe quotes are waiting on Printlet (see open items).

### Checkout and Printlet
- Printlet access goes through `Contracts\PrintletClient` (one method per OpenAPI operationId). `HttpPrintletClient` is bound when `PRINTLET_API_KEY` is set (`PrintletConfig`: key never defaulted, environment from the `prnt_test_`/`prnt_live_` prefix, live refused without `PRINTLET_ALLOW_LIVE`); otherwise `UnavailablePrintletClient` throws. Every POST's `Idempotency-Key` is stored via `PrintletOperations` (`printlet_operations`) and reused on retry. Jobs live in `app/Jobs/Printlet` and share the retry policy in `InteractsWithPrintlet`. Read `docs/PRINTLET.md` (operation map, going live) and `docs/PRINTLET-OPEN-ITEMS.md` (what Printlet hasn't specified yet) before touching this area.
- Cart checkout (`CheckoutController@store`) and "Order now" (`OrderNowController`, one line from the listing page, open to guests) both validate with `CheckoutDetailsRequest` and go through `Services\Checkout\CheckoutFlow`: a COD order from a phone the customer has not verified waits (pending payload in session) for a WhatsApp code at `/checkout/verify-phone`; a guest's account (no password, email unverified) is created only after that code. `Actions\Checkout\PlaceOrder` creates the local `Order` + `OrderItem`s (frozen price breakdown and `printlet_configuration` snapshot, `orders.phone_verified_at`). COD orders then queue `SubmitOrderToPrintletJob` (quote → margin guard against the snapshot → order), which queues `VerifyCodOrderJob` (→ `CodVerifier`, shared with the admin `verify-cod` action) when the phone was verified; Instapay orders are queued when an admin verifies the transfer. Orders with no `printlet_order_id` are `isPendingSubmission()`; failures put the order `on_hold` with `submission_error`. A `submit_token` makes double submits return the same order.
- Payment methods are drivers implementing `Contracts\PaymentMethodInterface` (`CashOnDeliveryPayment`, `InstapayPayment`). COD → `pending_verification`; Instapay → `pending_payment`; customer payment is confirmed by WhatsApp-verified phone (COD, automatic) or admin verification, never derived from Printlet status.
- Paying Printlet (wallet only, `FulfillmentPayment`) is manual (`orders.pay-fulfillment`) or automatic per `FulfillmentSetting` (prepaid after submission, COD only after verification).
- Status comes back via `POST /webhooks/printlet` (`WebhookController`, raw-body HMAC via `WebhookVerifier`, fails closed) and `printlet:sync-events`; both persist to `printlet_events` (unique `event_id`) and `ProcessPrintletEventJob` refetches the resource. `PrintletOrderStatusMapper` is the only place Printlet state updates an `Order`, and only moves it forward.
- Catalog: `printlet:sync-catalog [--changes]` (`CatalogSync`); checkout cities map to Printlet ids through `CatalogCityResolver`. Designs upload artwork via `UploadDesignArtworkJob`/`PollArtworkJob`; previews via `GenerateListingPreviewJob`. Sync commands are scheduled in `routes/console.php` once a key is configured.
- Interim shipping and the city list live in `config/shop.php`; `config('services.printlet')` holds `PRINTLET_*` settings.

### Side effects via observers
- `OrderObserver` (attached via `#[ObservedBy]` on `Order`): queues status emails (the `confirmed` one carries a sign-in link for never-signed-in accounts); on `delivered` calls `WalletService::holdOrderEarnings`, on `cancelled` calls `cancelOrderEscrow`.
- Pricing observers (`ListingPricingObserver`, `ArtistPricingProfileObserver`, `PricingSettingObserver`, registered in `AppServiceProvider`) dispatch `RepriceListingJob`/`RepriceAllListingsJob` → `Services\Pricing\RepriceListing` → `PricingCalculator`.

### Money
- `PricingCalculator` computes retail = print cost + artist profit (interpolated between artist min/max across a listing's variant costs) + platform cut (% + fixed fee), rounded up to a step. Limits come from `PricingSetting::current()` server-side. (Amounts are decimal EGP today; integer minor units is plan item 1.9.)
- `WalletService` is a micro-ledger: every balance change writes a `WalletTransaction` with before/after for both `balance` and `pending_balance`, under `lockForUpdate`, idempotent per (wallet, reference, category). Earnings are held in escrow for `payout_holding_days` after delivery. See `docs/PLAN-wallet-micro-ledger.md`.

### Cart
Cart lines reference a `ListingVariant` (+ optional `phone_model`; line key `lv{id}[-pm{hash}]`). `Services\Cart\CartManager` (singleton) picks `SessionCartDriver` for guests and `DatabaseCartDriver` for logged-in users, merging the session cart into the DB cart on login (`Listeners\MergeCartOnLogin`).

### UI
Mix of classic controllers + Blade views (storefront, admin pages under `resources/views`) and full-page Livewire components (`app/Livewire/Admin/*`, `app/Livewire/Artist/*` with views in `resources/views/livewire/`). Flux UI components; Tailwind via Vite.

## Planning docs

`docs/` holds the working plans — check them before touching related areas:
- `PLAN-remediation-and-redesign.md` — phased checklist of audit fixes (IDs like C1/H5 reference `PRODUCTION_READINESS_AUDIT.md`) and the target redesign (Design / CatalogProduct / Listing replacing `Product`/`Variant`). Principle: don't patch code the redesign replaces; one finding per change, each with a test that fails before and passes after; money changes ship only with ledger tests. Tick boxes as items are completed.
- `system-flowchart.md` — mermaid diagrams of the end-to-end flows.
- `PLAN-pricing-strategy.md`, `PLAN-persistent-cart.md`, `PLAN-wallet-micro-ledger.md`.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
