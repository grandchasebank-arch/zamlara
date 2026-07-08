# Admin Panel Screen Map — UI modification reference

Full scrape of admin screens for GrandBank and Zamlara. Use when reorganizing navigation and modernizing Filament UI.

**UI target:** Filament default theme (Tailwind), table-first layouts, relation managers for nested data — **not** GrandBank Bootstrap modals.

---

## GrandBank — screen inventory

Base URL: `http://localhost:8000/admin/dashboard` (login at `/admin/login`)

### Auth (outside main layout)

| Screen ID | Title | Path | Primary UI |
|-----------|-------|------|------------|
| GB-A01 | Admin login | `/admin/login` | Email, password form |
| GB-A02 | 2FA verify | `/admin/2fa` | 5-digit code input |
| GB-A03 | Forgot password | `/admin/forgot-password` | Email request |
| GB-A04 | Reset password | `/admin/reset-password/{email}` | New password form |

### Core

| Screen ID | Title | Path | Primary UI | Key actions |
|-----------|-------|------|------------|-------------|
| GB-01 | Dashboard | `/admin/dashboard` | 4 stat cards (deposits, pending deposits, transfers, users), welcome header, quick buttons (Deposits, Transfers, Users) | Navigate to queues |
| GB-02 | Manage Users | `/admin/dashboard/manageusers` | Data table: users searchable | View user, bulk actions |
| GB-03 | Create New User | `/admin/dashboard/createnewuser` | Multi-field registration form | Save user |
| GB-04 | User Details | `/admin/dashboard/user-details/{id}` | Profile header, tabs, **many modals**: Top Up, Edit, Block, Switch User, Reset Password, Send Mail, Clear Account, Login Activity link | `switchuser`, fund/debit, block |
| GB-05 | Login Activity | `/admin/dashboard/login-activity/{id}` | Activity table per user | — |

### Applications (KYC)

| Screen ID | Title | Path | Primary UI | Key actions |
|-----------|-------|------|------------|-------------|
| GB-10 | KYC Applications list | `/admin/dashboard/kyc-applications` | Table: applicant, status, date | Open application |
| GB-11 | KYC Application detail | `/admin/dashboard/kyc-application/{id}` | PII fields, document images, process form | Accept / Reject |

### Transactions

| Screen ID | Title | Path | Primary UI | Key actions |
|-----------|-------|------|------------|-------------|
| GB-20 | Transfer Transactions | `/admin/dashboard/mwithdrawals` | Withdrawal queue table | Process withdrawal |
| GB-21 | Process Withdrawal | `/admin/dashboard/process-withdrawal-request/{id}` | Detail + approve/reject | — |
| GB-22 | Users Deposits | `/admin/dashboard/mdeposits` | Deposit queue table | View image, approve |
| GB-23 | Deposit image | `/admin/dashboard/viewimage/{id}` | Image viewer | — |

### Product modules (banking — skip in Zamlara)

| Screen ID | Title | Notes |
|-----------|-------|-------|
| GB-30 | Active loans | Loan applications list |
| GB-31 | Virtual Cards | All / Pending / Settings |
| GB-32 | IRS Refunds | All / Pending / Settings |

### Communications

| Screen ID | Title | Path | Primary UI |
|-----------|-------|------|------------|
| GB-40 | Email Services | `/admin/dashboard/email-services` | Bulk / single email tools |

### Staff

| Screen ID | Title | Path | Primary UI |
|-----------|-------|------|------------|
| GB-50 | Add Manager | `/admin/dashboard/addmanager` | Admin create form |
| GB-51 | Manage Admins | `/admin/dashboard/madmin` | Admin table (type, status) |

### Settings

| Screen ID | Title | Path | Primary UI |
|-----------|-------|------|------------|
| GB-60 | App Settings | `appsettingshow` | Site name, KYC toggles, currency, etc. |
| GB-61 | Payment Settings | `paymentview` | Payment methods CRUD |
| GB-62 | Appearance Settings | `admin.appearance` | Theme / branding |
| GB-63 | IP Address | `/admin/dashboard/ipaddress` | Blocklist table |

---

## Zamlara — screen inventory (Filament)

Base URL: `http://localhost:8000/admin`  
Login: `admin@example.com` / `password` (after seed)

### Dashboard

| Screen ID | Title | Path | Widgets / UI | Modify |
|-----------|-------|------|--------------|--------|
| Z-00 | Dashboard | `/admin` | `AdminOverviewStats` (Users, Categories, DB driver), `AccountWidget` | **Replace stats** with members, pending upgrades, pending receipts; add quick-link header actions |

### Membership (current group)

| Screen ID | Title | Path | List columns | Form sections | Actions |
|-----------|-------|------|--------------|---------------|---------|
| Z-10 | Tiers — List | `/admin/tiers` | name, label, price, rank, is_active | — | Create, Edit, Delete |
| Z-11 | Tiers — Create | `/admin/tiers/create` | — | name, label, price, rank, description, benefits, is_active | Save |
| Z-12 | Tiers — Edit | `/admin/tiers/{id}/edit` | — | same as create | Save, Delete |
| Z-20 | Badges — List | `/admin/badges` | name, tier_required, description, permission toggles | — | Create, Edit, Delete |
| Z-21 | Badges — Create/Edit | `/admin/badges/create`, `.../edit` | — | name, tier_required, description, permissions | Save |

### Operations (current group)

| Screen ID | Title | Path | List columns | Sub-screens | Actions |
|-----------|-------|------|--------------|-------------|---------|
| Z-30 | Upgrade Requests — List | `/admin/upgrade-requests` | member, from/to tier, status, paid/total, created | — | Create, Edit |
| Z-31 | Upgrade Requests — Edit | `/admin/upgrade-requests/{id}/edit` | — | status, tiers, amounts, admin_notes, reviewed_by | Save |
| Z-32 | Payment Receipts (tab) | edit → RelationManager | amount, status, file link, submitted/reviewed, admin_note | — | **Accept**, **Reject** |
| Z-40 | Notifications — List | `/admin/app-notifications` | member, type, title, read, created | — | Create, Edit |
| Z-41 | Notifications — Create/Edit | `/admin/app-notifications/create`, `.../edit` | — | member, type, title, message, read | Save |

### User Management (current group)

| Screen ID | Title | Path | List columns | Form sections | Actions |
|-----------|-------|------|--------------|---------------|---------|
| Z-50 | Users — List | `/admin/users` | name, email, is_admin, verified, created | — | **Log in as user** (new tab), Edit |
| Z-51 | Users — Create/Edit | `/admin/users/create`, `.../edit` | — | name, email, password, is_admin | Save |
| Z-60 | Members — List | `/admin/members` | name, email, tier, role, status, user link, badge | — | Edit, bulk **Send notification** |
| Z-61 | Members — Create/Edit | `/admin/members/create`, `.../edit` | — | Account link (user_id, email, name), Membership (tier, badge, status, role, clearance), Profile (title, location, dates, avatar) | Save, Delete |

### Content

| Screen ID | Title | Path | List columns | Form | Notes |
|-----------|-------|------|--------------|------|-------|
| Z-70 | Categories — List | `/admin/categories` | name, slug, sort_order, is_active | — | GrandBank had similar under commented “Membership courses” |
| Z-71 | Categories — Create/Edit | `/admin/categories/*` | — | name, slug, sort_order, is_active | |

### System

| Screen ID | Title | Path | UI blocks | Fields |
|-----------|-------|------|-----------|--------|
| Z-80 | Settings | `/admin/settings` | Site, Company, Mail sections | site_name, tagline, logo_url, support_email, maintenance_mode, **upgrade_enabled**, company_*, mail_* |
| Z-90 | Feature Flags — List | `/admin/feature-flags` | key, label, category, enabled, override count | — |
| Z-91 | Feature Flags — Edit | `/admin/feature-flags/{key}/edit` | — | key, label, category, enabled, description |
| Z-92 | Member Overrides (tab) | feature flag edit → RelationManager | member, enabled, note, set_by | upsert overrides |

---

## Cross-reference: where GrandBank actions live in Zamlara

| GrandBank action (screen) | Zamlara location |
|---------------------------|------------------|
| Switch user (GB-04) | Z-50 Users → **Log in as user** |
| KYC queue (GB-10) | Z-30 Upgrade Requests (filter by status) |
| KYC process (GB-11) | Z-32 Payment Receipts accept/reject |
| Manage users table (GB-02) | Z-60 Members (+ Z-50 Users for login) |
| Create user (GB-03) | Z-51 + Z-61 create forms |
| Email services (GB-40) | Z-40 Notifications + Z-60 bulk notify |
| Manage admins (GB-51) | Z-50 Users (`is_admin` column + filter) |
| App settings (GB-60) | Z-80 Settings |
| Dashboard quick links (GB-01) | Z-00 Dashboard (**to build**) |

---

## UI modification notes (modern Filament)

### Global
- Keep Filament sidebar groups; rename per `ADMIN_PANEL_COMPARISON.md` §5
- Use `navigationSort` within groups to match GrandBank top-to-bottom priority
- Collapse **System** group by default (already done in `AdminPanelProvider`)
- No custom Blade layouts — tables, forms, relation managers only

### Dashboard (Z-00)
- [ ] Stats row: `Member` count, `MemberStatus::Active` count, upgrade requests in review, pending receipts
- [ ] Quick actions: `MembersResource::getUrl()`, `UpgradeRequestResource::getUrl()`, `AppNotificationResource::getUrl('create')`
- [ ] Remove or demote Categories / database driver stat

### Users & Members
- [ ] Members list = primary “Manage Users” entry (GrandBank GB-02)
- [ ] Users list = login accounts + impersonate + staff flag
- [ ] Member edit: surface linked `user_id` prominently; link to Users edit
- [ ] Consider row action “Open login account” when `user_id` set

### Applications & Payments
- [ ] Upgrade Requests list: badge colors by `UpgradeRequestStatus`
- [ ] Default filter: `PAYMENT_SUBMITTED`, `UNDER_REVIEW`
- [ ] Edit page: put Payment Receipts relation manager **first** (above form) — mirrors GrandBank KYC detail prominence

### Communications
- [ ] Notifications create = GrandBank “email one user”
- [ ] Members bulk notify = GrandBank bulk email pattern

### System
- [ ] Settings: group `upgrade_enabled` near top (ops-critical)
- [ ] Feature flags: keep under System; optional nav badge for override count

---

## Screen count summary

| App | Auth screens | Main app screens | Total active |
|-----|--------------|------------------|--------------|
| GrandBank | 4 | ~20 active sidebar (+ ~15 banking extras) | ~39 routes in admin group |
| Zamlara | 1 (Filament login) | 10 resources × (list + create + edit) + 2 relation managers + settings page | **~25 Filament screens** |

---

## File index (Zamlara — change these for reorg)

| Concern | File |
|---------|------|
| Nav group enum | `app/Enums/AdminNavigationGroup.php` |
| Group order / collapse | `app/Providers/Filament/AdminPanelProvider.php` |
| Per-resource group + sort | `app/Filament/Resources/*/*Resource.php` |
| Dashboard widgets | `app/Filament/Widgets/AdminOverviewStats.php` |
| Impersonate action | `app/Filament/Resources/Users/Tables/UsersTable.php` |
| Receipt review UI | `app/Filament/Resources/UpgradeRequests/RelationManagers/PaymentReceiptsRelationManager.php` |
