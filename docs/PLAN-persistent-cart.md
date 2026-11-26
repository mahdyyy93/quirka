# Implementation Plan: Persistent Cart & Guest-to-User Merge

## Overview
Implement a **dual-cart architecture** for Quirka using the **Strategy Pattern** (`CartDriverInterface` with `SessionCartDriver` for guests and `DatabaseCartDriver` for authenticated users), coordinated by a `CartManager` and preserving `App\Services\Cart` as the unified public entry point.

When a guest user adds items to their session cart and logs in (or registers), an `Illuminate\Auth\Events\Login` listener automatically moves those items into their persistent database cart (`carts` + `cart_items` keyed by `user_id`). If the user already had items saved in their persistent cart, both carts are merged additively (quantities summed and capped at `99` per line) and a toast notification informs the user that an existing cart was found and merged.

- **Project Type:** WEB (Laravel + Blade + Alpine.js + Tailwind)
- **Design Pattern:** Strategy Pattern (`CartDriverInterface`) + Manager/Facade (`CartManager` / `Cart`) + Event Listener (`MergeCartOnLogin`)

---

## Architecture & Flow

```mermaid
flowchart TD
    Req["Cart Request / View Read"] --> Facade["App\\Services\\Cart -> CartManager"]
    Facade -->|"Auth::guest()"| Sess["SessionCartDriver\n(session('cart'))"]
    Facade -->|"Auth::check()"| DBDrv["DatabaseCartDriver\n(carts + cart_items by user_id)"]

    Sess -->|"User Logs In / Registers"| Evt["Illuminate\\Auth\\Events\\Login"]
    Evt --> Listener["MergeCartOnLogin Listener"]
    Listener --> Check{"Session Cart\nNon-Empty?"}
    Check -- No --> Done(["Use Persistent DB Cart"])
    Check -- Yes --> ExistCheck{"Existing DB Cart\nHas Items?"}
    ExistCheck -- No --> Move["Move session lines into DB Cart\nClear session('cart')"]
    ExistCheck -- Yes --> Merge["Additive Merge (cap qty at 99)\nClear session('cart')\nFlash merge toast message"]
    Move --> Done
    Merge --> Done
```

### Strategy Interface & Drivers
- **`App\Contracts\CartDriverInterface`**:
  - `raw(): array`
  - `count(): int`
  - `add(Product $product, ?Variant $variant, int $quantity, ?string $size = null, ?string $color = null): array`
  - `setQuantity(string $key, int $quantity): void`
  - `remove(string $key): void`
  - `clear(): void`
  - `items(): Collection`
- **`App\Services\Cart\SessionCartDriver`**: Encapsulates the existing `session('cart')` logic from `app/Services/Cart.php`.
- **`App\Services\Cart\DatabaseCartDriver`**: Reads/writes `Cart` & `CartItem` models scoped to the authenticated `User`, wrapped in `DB::transaction()` where needed and hydrated cleanly with `Product` + `Variant` eager loading (dropping unavailable products just like `SessionCartDriver::items()`).
- **`App\Services\Cart\CartManager`**: Resolves `DatabaseCartDriver` when `Auth::check()` is true and `SessionCartDriver` otherwise, and provides `mergeSessionIntoDatabase(User $user): bool` (returns `true` when an existing non-empty DB cart was merged with a non-empty session cart).
- **`App\Services\Cart`**: Delegates static calls (`lineKey`, `raw`, `count`, `add`, `setQuantity`, `remove`, `clear`, `items`) to `app(CartManager::class)` so `CartController`, `CheckoutController`, and existing callers remain backwards-compatible.

---

## Proposed Database Schema

### 1. `carts` Table
- `id`: `bigIncrements`
- `user_id`: `foreignId` (`unique`, constrained to `users.id`, `cascadeOnDelete`)
- `timestamps`

### 2. `cart_items` Table
- `id`: `bigIncrements`
- `cart_id`: `foreignId` (constrained to `carts.id`, `cascadeOnDelete`)
- `line_key`: `string(64)` (deterministic `p{product_id}-v{variant_id|0}` so uniqueness works reliably even when `variant_id` is `NULL` across SQLite/MySQL)
- `product_id`: `foreignId` (constrained to `products.id`, `cascadeOnDelete`)
- `variant_id`: `foreignId` (`nullable`, constrained to `variants.id`, `nullOnDelete`)
- `quantity`: `unsignedSmallInteger` (bounded `1..99` on writes)
- `size`: `string(50)` `nullable`
- `color`: `string(50)` `nullable`
- `timestamps`
- **Unique Index:** `unique(['cart_id', 'line_key'])`

---

## File Structure

### New Files
- `database/migrations/2026_11_22_000001_create_carts_table.php`
- `database/migrations/2026_11_22_000002_create_cart_items_table.php`
- `app/Models/Cart.php`
- `app/Models/CartItem.php`
- `app/Contracts/CartDriverInterface.php`
- `app/Services/Cart/SessionCartDriver.php`
- `app/Services/Cart/DatabaseCartDriver.php`
- `app/Services/Cart/CartManager.php`
- `app/Listeners/MergeCartOnLogin.php`
- `tests/Feature/PersistentCartTest.php`

### Modified Files
- `app/Models/User.php` — add `cart(): HasOne` relationship
- `app/Services/Cart.php` — delegate static API to `CartManager`
- `app/Providers/AppServiceProvider.php` — bind `CartManager` and register `Login` → `MergeCartOnLogin` (or auto-discovered listener)
- `resources/views/layouts/navigation.blade.php` — replace `session()->get('cart', [])` with `App\Services\Cart::count()`, and support merge toast display cleanly
- `resources/views/partials/cart-drawer.blade.php` — replace `session()->get('cart', [])` with `App\Services\Cart::count()`
- `resources/views/layouts/app.blade.php` (or shared toast partial) — ensure the cart-merge toast (`session('cart_merged')` / `session('info')` / `session('success')`) is visible on both desktop and mobile viewports after login redirect

---

## Success Criteria
1. Guests continue using `session('cart')` with zero regressions in existing `CartTest` behavior.
2. Logged-in users persist cart additions, quantity updates, removals, and checkout clears in `carts` / `cart_items`, surviving logout/login and cross-device sessions.
3. Logging in with a non-empty session cart moves items into the user's database cart and clears `session('cart')`.
4. When both a non-empty session cart and a non-empty database cart exist on login, items merge additively (quantities summed, capped at `99`), and a toast notifies the user: *"We found an existing saved cart on your account and merged your items."*
5. `navigation.blade.php` and `cart-drawer.blade.php` show the accurate persistent cart count immediately after login.

---

## Task Breakdown

### Phase 1 — P0 Foundation (Schema & Models)
- **T1: Create `carts` and `cart_items` migrations**
  - **Agent:** `database-architect` | **Skills:** `database-design`, `eloquent-expert`
  - **Priority:** P0 | **Dependencies:** None
  - **INPUT → OUTPUT → VERIFY:** Migration files creating `carts` and `cart_items` with `user_id` unique FK and `(cart_id, line_key)` unique index → Run `php artisan migrate:fresh --seed` (or test DB migration) and confirm schema columns & constraints exist.
- **T2: Create `Cart` and `CartItem` Eloquent models + `User::cart()` relation**
  - **Agent:** `backend-specialist` | **Skills:** `eloquent-expert`, `clean-code`
  - **Priority:** P0 | **Dependencies:** T1
  - **INPUT → OUTPUT → VERIFY:** `app/Models/Cart.php`, `app/Models/CartItem.php`, and `User::cart()` `HasOne` relation with `casts()` (`quantity => integer`) → Verify relationships resolve cleanly via Tinker/unit test.

### Phase 2 — P1 Core (Strategy Pattern & Login Merge)
- **T3: Define `CartDriverInterface` and implement `SessionCartDriver`**
  - **Agent:** `backend-specialist` | **Skills:** `laravel-best-practices`, `clean-code`
  - **Priority:** P1 | **Dependencies:** None
  - **INPUT → OUTPUT → VERIFY:** `app/Contracts/CartDriverInterface.php` and `app/Services/Cart/SessionCartDriver.php` extracting existing session logic verbatim → Verify all guest cart methods behave identically to current `App\Services\Cart`.
- **T4: Implement `DatabaseCartDriver`**
  - **Agent:** `backend-specialist` | **Skills:** `eloquent-expert`, `laravel-best-practices`
  - **Priority:** P1 | **Dependencies:** T2, T3
  - **INPUT → OUTPUT → VERIFY:** `app/Services/Cart/DatabaseCartDriver.php` implementing `CartDriverInterface` scoped to `Auth::user()`, capping line quantities at `99`, hydrating `Product`/`Variant`, and filtering unavailable products → Verify CRUD + hydration in feature tests.
- **T5: Implement `CartManager`, wire `App\Services\Cart`, and register bindings**
  - **Agent:** `backend-specialist` | **Skills:** `laravel-best-practices`, `clean-code`
  - **Priority:** P1 | **Dependencies:** T3, T4
  - **INPUT → OUTPUT → VERIFY:** `app/Services/Cart/CartManager.php` resolving driver dynamically via `Auth::check()`, `App\Services\Cart` delegating to `CartManager`, and `AppServiceProvider` registration → Run existing `php artisan test tests/Feature/CartTest.php tests/Feature/CheckoutTest.php` and confirm all pass.
- **T6: Implement `MergeCartOnLogin` listener for `Illuminate\Auth\Events\Login`**
  - **Agent:** `backend-specialist` | **Skills:** `laravel-best-practices`, `error-handling-mastery`
  - **Priority:** P1 | **Dependencies:** T5
  - **INPUT → OUTPUT → VERIFY:** `app/Listeners/MergeCartOnLogin.php` executing inside `DB::transaction()`: moves `SessionCartDriver::raw()` lines into `DatabaseCartDriver` for `$event->user`, detects if the DB cart already contained items, performs additive merge (sum quantities, cap at `99`), clears `session('cart')`, and flashes `cart_merged` (and/or `info`) toast message when an existing cart was merged → Verify via login feature test (empty DB cart vs existing DB cart).

### Phase 3 — P2 UI/UX (Navigation, Cart Drawer & Merge Toast)
- **T7: Replace direct `session('cart')` reads in views & render merge toast**
  - **Agent:** `frontend-specialist` | **Skills:** `blade-mastery`, `frontend-design`
  - **Priority:** P2 | **Dependencies:** T5, T6
  - **INPUT → OUTPUT → VERIFY:** Update `resources/views/layouts/navigation.blade.php` and `resources/views/partials/cart-drawer.blade.php` to use `App\Services\Cart::count()`; add/extend the gallery-styled toast notification (visible on both desktop and mobile, e.g. in `layouts/app.blade.php` / `navigation.blade.php`) to display the `cart_merged` toast when two carts are merged on login → Verify logged-in user sees updated badge count and merge toast after login redirect.

### Phase 4 — P3 Testing & Quality
- **T8: Add comprehensive `PersistentCartTest` feature suite**
  - **Agent:** `test-engineer` | **Skills:** `testing-patterns`, `clean-code`
  - **Priority:** P3 | **Dependencies:** T6, T7
  - **INPUT → OUTPUT → VERIFY:** `tests/Feature/PersistentCartTest.php` covering:
    1. Logged-in user cart persists in DB across logout and re-login.
    2. Guest session cart moves to DB cart on login without merge toast when DB cart was empty, and `session('cart')` is cleared.
    3. Guest session cart + existing non-empty DB cart performs additive merge (matching variants summed & capped at `99`, distinct variants preserved) and flashes the merge toast message.
    4. Registration (`RegisteredUserController`) with guest session items migrates items to the new user's persistent cart.
    5. Checkout clears the persistent DB cart after order creation.
    6. Unavailable/deleted products are safely dropped during DB cart hydration.
    → Run `php artisan test tests/Feature/PersistentCartTest.php`.

---

## Phase X: Final Verification Checklist
- [ ] Run `php artisan test` (all feature & unit tests pass, including `CartTest`, `CheckoutTest`, `PersistentCartTest`)
- [ ] Run `./vendor/bin/pint --test` (code formatting passes)
- [ ] Run `php .agent/scripts/checklist.php` (project audit passes)
- [ ] Verify merge toast displays cleanly on login redirect in both desktop and mobile views
- [ ] Update Phase X completion marker in this plan once verified
