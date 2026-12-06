# Artist Application Flow Implementation Plan

## Overview
Implement the complete Artist Application & Manual Review workflow in Quirka so authenticated customers can apply to become artists, review and accept a versioned Artist Policy & Agreement, and undergo manual review by authorized operations/admin staff before receiving the `artist` role (with queued wallet provisioning upon approval).

## Project Type
WEB (Laravel 13 + Livewire 4 + Alpine.js + Tailwind CSS + Spatie Permission)

## Architecture & Decisions
- **Registration:** Remove public `artist` self-registration from `RegisteredUserController` & `auth/register.blade.php`; all signups default strictly to `customer`.
- **Reapplication:** Rejected applicants can reapply after a configurable cooldown (`config/artist_application.php`, default `7` days), creating a new `artist_applications` record while preserving prior applications and review history.
- **Authorization:** Guard admin review routes & actions with granular `artist-applications.*` permissions (`artist-applications.index`, `artist-applications.under-review`, `artist-applications.approve`, `artist-applications.reject`) compatible with `RoutePermissionSynchronizer` and `EnsureUserIsAdmin`, so a manually created `operations` role can be assigned these permissions in `/roles`.
- **Entry Points & Wallet:** Add "Become an artist / sell with us" link on the main gallery page (`shop.blade.php`), "Sell your designs" button in navigation bars (`navigation.blade.php`), status card in `/profile`, and queue `ProvisionArtistWalletJob` after application approval. Gate `Artist Wallet` visibility/access to artists & admins.

## File Structure
- `config/artist_application.php`
- `app/Enums/ArtistApplicationStatus.php`
- `database/migrations/2026_11_26_000001_create_artist_applications_table.php`
- `database/migrations/2026_11_26_000002_create_artist_application_histories_table.php`
- `app/Models/ArtistApplication.php`, `app/Models/ArtistApplicationHistory.php`, `app/Models/User.php`
- `database/factories/ArtistApplicationFactory.php`
- `app/Http/Requests/StoreArtistApplicationRequest.php`, `app/Http/Requests/ReviewArtistApplicationRequest.php`
- `app/Policies/ArtistApplicationPolicy.php`
- `app/Jobs/ProvisionArtistWalletJob.php`
- `app/Services/ArtistApplicationService.php`
- `app/Http/Controllers/ArtistApplicationController.php`, `app/Http/Controllers/Admin/ArtistApplicationReviewController.php`
- `app/Livewire/Artist/BecomeArtist.php`, `resources/views/livewire/artist/become-artist.blade.php`
- `app/Livewire/Admin/ArtistApplicationManager.php`, `resources/views/livewire/admin/artist-application-manager.blade.php`
- `resources/views/components/artist-policy.blade.php`
- Updates to `routes/web.php`, `app/Http/Middleware/EnsureUserIsAdmin.php`, `app/Services/RoutePermissionSynchronizer.php`, `database/seeders/RolesAndPermissionsSeeder.php`, `app/Http/Controllers/Auth/RegisteredUserController.php`, `resources/views/auth/register.blade.php`, `resources/views/shop.blade.php`, `resources/views/layouts/navigation.blade.php`, `resources/views/profile/edit.blade.php`, `resources/views/partials/footer.blade.php`
- Tests in `tests/Feature/ArtistApplication/` and `tests/Feature/Auth/RegistrationTest.php`

## Task Breakdown
- [x] **Task 1 (Config & Schema):** Create `config/artist_application.php`, `ArtistApplicationStatus` enum, migrations (`artist_applications` with `active_user_id` uniqueness lock, `artist_application_histories`), models, and factory → Verify: `php artisan migrate --env=testing` succeeds cleanly.
- [x] **Task 2 (Auth, Permissions & Registration):** Update `RolesAndPermissionsSeeder`, `RoutePermissionSynchronizer`, `EnsureUserIsAdmin`, `ArtistApplicationPolicy`, `RegisteredUserController`, and `auth/register.blade.php` → Verify: `RegistrationTest` & `RolePermissionTest` pass.
- [x] **Task 3 (Service, Job & Controllers):** Implement `StoreArtistApplicationRequest`, `ReviewArtistApplicationRequest`, `ProvisionArtistWalletJob`, `ArtistApplicationService` (concurrency-safe submission, status transitions, role elevation, history), and HTTP controllers + routes → Verify: Route list and service transitions work in tests.
- [x] **Task 4 (Customer UI & Entry Points):** Build `BecomeArtist` Livewire component, `artist-policy.blade.php`, and entry points in `shop.blade.php`, `navigation.blade.php`, `profile/edit.blade.php`, and `footer.blade.php` → Verify: Livewire component renders, validates, submits, and respects status states.
- [x] **Task 5 (Operations Review UI):** Build `ArtistApplicationManager` Livewire component and Blade view for operations/admin review (`PENDING` -> `UNDER_REVIEW` -> `APPROVED`/`REJECTED`) → Verify: Authorized users can review/approve/reject; unauthorized users get 403.
- [x] **Task 6 (Tests & Verification):** Write comprehensive feature tests covering submission, validation, duplicate/concurrent prevention, policy consent/versioning, authorization, approval role grant, queued wallet job, and reapplication cooldown → Verify: Pint, PHPStan (new/touched files), and PHPUnit pass.

## Phase X: Final Verification Checklist
- [x] `./vendor/bin/pint --test` passes on all new and test files
- [x] `./vendor/bin/phpstan analyse` passes on all new and touched files (`errors: 0`)
- [x] `php artisan test tests/Feature/ArtistApplication tests/Feature/Auth/RegistrationTest.php` passes (`17 passed, 104 assertions`)
- [x] `npm run build` succeeds (`vite build`)
- [x] Scope restrictions verified (no artwork upload, product creation, storefront, or payout processing added)
