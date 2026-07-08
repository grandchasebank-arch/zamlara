# Zamlara — Build Progress Checklist

Ordered build plan for the member portal. Check off items as they are completed.

**Skipped by decision:** OTP auth (items 25, 28, 29, 30) — using Breeze password login instead.

Legend: `[x]` done · `[ ]` pending · `[~]` skipped

---

## Foundation

- [x] **1.** Eloquent models for all migrated tables (`Badge`, `AppNotification`, `UpgradeRequest`, `PaymentReceipt`, `Settings`, `FeatureFlag`, `MemberFeatureOverride`, `OtpCode`, `ProfitDistribution`, `TierChangeHistory`, `EventBooking`) with `HasUuids` where applicable
- [x] **2.** PHP enums for `members.role`, `members.status`, `members.clearance`, receipt/request statuses, etc.
- [x] **3.** Model relationships (`Member`→badge/tier/notifications/upgradeRequests; etc.)
- [x] **4.** `SettingsSeeder` — singleton row `id = 1`
- [x] **5.** `FeatureFlagSeeder` — default flag keys
- [x] **6.** `BadgeSeeder` — starter badges (optional)
- [x] **7.** `Member::isAdmin()`, `Member::isActive()`, casts/fillable cleanup
- [x] **8.** `PaymentReceipt::creating()` observer — sync `member_id` from parent `UpgradeRequest`
- [x] **9.** Register model observers in `AppServiceProvider`

## Auth & request context

- [x] **10.** Install Sanctum + register `routes/api.php` in `bootstrap/app.php` *(API layer only — separate from Inertia session auth in `routes/web.php`)*
- [x] **11.** Sanctum token auth for `routes/api.php` — token issuance for mobile/third-party clients *(Inertia portal keeps Breeze session login; see item 51)*
- [x] **12.** `EnsureHasMember` middleware
- [x] **13.** `EnsureMemberIsAdmin` middleware (`members.role === 'admin'`)
- [x] **14.** Register middleware aliases in `bootstrap/app.php`
- [x] **15.** Bind/share current member on request (`HandleInertiaRequests` + request macro)
- [x] **16.** Laravel policies for member-scoped resources

## Global config & read APIs

- [x] **17.** `Settings` model + `Settings::current()` singleton accessor
- [x] **18.** `FeatureFlagService` — global flag + per-member override resolution
- [x] **19.** `routes/api.php` read route: tiers list *(JSON envelope; Inertia equivalent covered in item 51)*
- [x] **20.** `routes/api.php` read route: public settings *(JSON envelope; Inertia equivalent covered in item 51)*
- [x] **21.** `routes/api.php` read route: resolved feature flags for current member *(JSON envelope; Inertia equivalent covered in item 51)*

## Member domain

- [x] **22.** `User/MemberProfileController` + Form Requests
- [x] **23.** Badge assign/clear on member
- [x] **24.** Admin: list/search members, promote role, change status/tier

## Infrastructure (non-OTP)

- [~] **25.** Configure mail transport in `.env` *(deferred — not needed until notification emails)*
- [x] **26.** Filesystem disk for payment receipt uploads + `storage:link`
- [x] **27.** Queue connection + worker for async mail/jobs

## OTP *(skipped — Breeze password login)*

- [~] **28.** `OtpService` + `OtpCode` verify/expire/rate-limit — **skipped**
- [~] **29.** OTP mailable — **skipped**
- [~] **30.** OTP auth routes — **skipped**

## Notifications

- [x] **31.** `NotificationService` + list/mark-read routes
- [x] **32.** Emit notifications from domain events (upgrade, receipt review, tier change)

## Upgrade / payments

- [x] **33.** `UpgradeRequestService` — tier rank rules, `upgrade_enabled` gate
- [x] **34.** User routes: submit/list own upgrade requests
- [x] **35.** `User/PaymentReceiptController` — upload, validation, storage
- [x] **36.** Receipt review service — accept/reject, `reviewed_by` member id
- [x] **37.** Admin routes: upgrade review queue
- [x] **38.** `TierChangeHistory` writer on tier mutations

## Secondary modules

- [x] **39.** `ProfitDistribution` routes
- [x] **40.** `EventBooking` routes
- [x] **41.** `MemberFeatureOverride` admin routes

## Filament back office (`users.is_admin`)

- [x] **42.** Filament `TierResource`
- [x] **43.** Filament `BadgeResource`
- [x] **44.** Filament `MemberResource`
- [x] **45.** Filament `UpgradeRequestResource` + receipts relation manager
- [x] **46.** Filament `FeatureFlagResource` + overrides
- [x] **47.** Filament Settings page (singleton)
- [x] **48.** Filament notifications / bulk notify
- [x] **49.** `AdminSeeder` — linked `Member` rows with `role = admin` for staff

## Portal UI (Inertia)

- [x] **50.** Share `member`, flags, unread notification count in `HandleInertiaRequests`
- [x] **51.** Inertia pages per domain (dashboard, profile, upgrades, receipts, notifications)

## Hardening & ship

- [x] **52.** Feature tests per domain (middleware, scoping, admin review, uploads)
- [x] **53.** Decide fate of `sessions_custom` (Sanctum-only vs custom tokens)
- [x] **54.** Production `.env` checklist (URL, mail, queue, storage, Sanctum domains)
- [x] **55.** Full smoke test: fresh DB → migrate → seed → register → portal flow

## UI Polish

See **[UI_FIX_CHECKLIST.md](UI_FIX_CHECKLIST.md)** for the full shadcn/ui migration plan (priority: Form → Badge → Profile → welcome → cleanup).

- [x] **56.** Forms → shadcn `Form` + zod (`receipts.tsx`, `upgrades.tsx`; `form-field.tsx` kept for profile)
- [ ] **57.** Status pills → shadcn `Badge` variants (`status-badge.tsx` → theme tokens)
- [ ] **58.** Profile / member info → shared `ProfileCard` (`Card` + `Avatar` + `Badge`)
- [ ] **59.** Landing page → rebuild `welcome.tsx` on shadcn or remove if unused
- [ ] **60.** Housekeeping — format `receipts.tsx` line endings; check `components/ui/` before new primitives
- [ ] **61.** Refactor Notifications page for mobile stacked cards (matching Upgrades' responsive list)
