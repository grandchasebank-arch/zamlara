# Admin Panel Comparison — GrandBank vs Zamlara

Purpose: map **information architecture** from GrandBank’s admin panel onto Zamlara’s Filament `/admin`, using **modern Filament UI** (not GrandBank’s legacy Blade theme).

Sources scraped:
- GrandBank: `resources/views/admin/sidebar.blade.php`, `routes/admin.php`, `resources/views/admin/dashboard.blade.php`
- Zamlara: `app/Filament/**`, `app/Providers/Filament/AdminPanelProvider.php`, `app/Enums/AdminNavigationGroup.php`

---

## 1. High-level architecture

| Aspect | GrandBank | Zamlara (current) |
|--------|-----------|-------------------|
| Stack | Blade + Bootstrap + jQuery modals | Filament 4 (Livewire + Tailwind) |
| URL prefix | `/admin/dashboard/*` | `/admin/*` |
| Staff auth | `admin` guard → `admins` table | `admin` guard → `users` (`is_admin`) |
| Customer identity | Same `users` table (banking fields) | Split: `users` (login) + `members` (profile) |
| Navigation | Flat sidebar + collapse submenus | Grouped sidebar (`AdminNavigationGroup` enum) |
| Dashboard | Custom stats cards + quick-action buttons | Filament Dashboard + `AdminOverviewStats` widget |
| User impersonation | `switchuser/{id}` → portal session | `admin/switch-user/{user}` → new tab, `web` guard |
| Review queues | KYC list, deposits, withdrawals | Upgrade requests + receipts relation manager |
| Settings | Multi-page settings subtree | Single `ManageSettings` page + feature flags resource |

---

## 2. GrandBank sidebar (active items only)

Scraped from live sidebar — commented/hidden items excluded.

| # | Label | Route / path | Role gate |
|---|-------|--------------|-----------|
| 1 | Dashboard | `/admin/dashboard` | All admins |
| 2 | Manage Users | `/admin/dashboard/manageusers` | All |
| 3 | Create New user | `createnewuser` | All |
| 4 | New User Application(s) | `kyc` (KYC queue) | All |
| 5 | Transfer Transactions | `mwithdrawals` | All |
| 6 | Users Deposits | `mdeposits` | All |
| 7 | Loan Applications → Active loans | `active-investments` | Super Admin, Admin |
| 8 | Virtual Cards → All / Pending / Settings | `admin.cards*` | Super Admin, Admin |
| 9 | IRS Refunds → All / Pending / Settings | `admin.irs-refunds.*` | Super Admin, Admin |
| 10 | Email Services | `emailservices` | Super Admin, Admin |
| 11 | Administrator(s) → Add / Manage | `addmanager`, `madmin` | Super Admin only |
| 12 | Settings → App / Payment / Appearance / IP | various | Super Admin only |

**GrandBank IA pattern:** Dashboard → **Users** → **Applications queue** → **Money in/out** → **Product modules** → **Comms** → **Staff** → **Settings**.

---

## 3. Zamlara sidebar (current)

| Group | Sort | Resource / page | Path |
|-------|------|-----------------|------|
| *(Dashboard)* | — | Filament Dashboard | `/admin` |
| **Membership** | 1 | Tiers | `/admin/tiers` |
| **Membership** | 2 | Badges | `/admin/badges` |
| **Operations** | 1 | Upgrade Requests | `/admin/upgrade-requests` |
| **Operations** | 3 | Notifications | `/admin/app-notifications` |
| **User Management** | 1 | Users | `/admin/users` |
| **User Management** | 2 | Members | `/admin/members` |
| **Content** | 1 | Categories | `/admin/categories` |
| **System** | 1 | Settings | `/admin/settings` |
| **System** | 2 | Feature flags | `/admin/feature-flags` |

**Zamlara IA pattern:** Dashboard → **Catalog** (tiers/badges) → **Ops** → **Users split** → **Content** → **System**.

---

## 4. Feature mapping (GrandBank → Zamlara)

| GrandBank screen | Zamlara equivalent | Status |
|------------------|-------------------|--------|
| Dashboard stats + quick links | Dashboard + `AdminOverviewStats` | **Partial** — stats don’t match domain (shows Categories, not members/upgrades) |
| Manage Users | **Members** list | Exists |
| Create New user | **Users** create + **Members** create | Split across two resources |
| User detail + actions (fund, block, switch) | **Members** edit + **Users** edit + impersonate | **Partial** — no fund/block/dormant; impersonate on Users |
| New User Application(s) (KYC) | **Upgrade Requests** (filter: under review) | **Analog** — different domain |
| KYC detail / process | Upgrade Request **edit** → Payment Receipts tab | Exists |
| Users Deposits | Payment receipts on upgrade request | **Nested**, not top-level nav |
| Transfer Transactions | *(none)* | **N/A** — banking only |
| Loan Applications | *(none)* | **N/A** |
| Virtual Cards / IRS Refunds | *(none)* | **N/A** |
| Email Services | **Notifications** + member bulk notify | **Partial** |
| Administrator(s) | **Users** with `is_admin` filter | **Partial** — no dedicated staff page |
| App Settings | **Settings** page | Exists |
| Payment / Appearance / IP settings | **Settings** + **Feature flags** | **Partial** — no IP/appearance pages |

---

## 5. Proposed Zamlara navigation (GrandBank-style order, modern UI)

Reorganize **groups and sort only** — no legacy UI, no banking screens.

```
Dashboard
  └─ Stats: total members, active members, pending upgrade requests,
             pending receipt reviews, unread notifications
  └─ Quick actions: Manage Members | Review Upgrades | Send Notification

Users & Accounts          ← GrandBank "Manage Users" + "Create" + "Administrators"
  1. Members              ← primary user list (membership truth)
  2. Users                ← login accounts, is_admin, impersonate
  3. (Create via resource header actions — no separate nav item)

Applications & Payments   ← GrandBank "KYC" + "Deposits" + receipt review
  1. Upgrade Requests     ← default filter: needs review / payment submitted
     └─ Edit screen: Payment Receipts relation tab (accept/reject)

Membership Catalog        ← GrandBank "plans" equivalent
  1. Tiers
  2. Badges

Communications            ← GrandBank "Email Services"
  1. Notifications

Content                   ← Zamlara-only (keep if used)
  1. Categories

System                    ← GrandBank "Settings"
  1. Settings
  2. Feature Flags
```

### Enum change preview

| Current `AdminNavigationGroup` | Proposed label | Notes |
|-------------------------------|----------------|-------|
| Membership | **Membership Catalog** | Tiers, Badges |
| Operations | **Applications & Payments** | Upgrade Requests, (future receipt queue) |
| UserManagement | **Users & Accounts** | Members first, then Users |
| Content | **Content** | unchanged |
| System | **System** | unchanged |

### Navigation sort preview

| Resource | New group | New sort |
|----------|-----------|----------|
| Members | Users & Accounts | 1 |
| Users | Users & Accounts | 2 |
| Upgrade Requests | Applications & Payments | 1 |
| Notifications | Communications | 1 |
| Tiers | Membership Catalog | 1 |
| Badges | Membership Catalog | 2 |
| Categories | Content | 1 |
| Settings | System | 1 |
| Feature flags | System | 2 |

---

## 6. Dashboard widget gap

| GrandBank dashboard shows | Zamlara should show (proposed) |
|---------------------------|--------------------------------|
| Total / pending deposits | Pending receipt reviews count |
| Total / pending transfers | Upgrade requests by status |
| Quick: Deposits, Transfers, Users | Quick: Members, Upgrade Requests, Notifications |
| Welcome + admin name | Keep Filament welcome + `AccountWidget` |

Current `AdminOverviewStats` shows **Users / Categories / Database driver** — replace with membership ops metrics.

---

## 7. What NOT to copy from GrandBank

| GrandBank pattern | Why skip |
|-------------------|----------|
| Bootstrap / Atlantis theme | Use Filament tokens |
| Modal-heavy user actions on one page | Use Filament tables, relation managers, actions |
| Banking screens (cards, IRS, loans, transfers) | Out of scope for Zamlara |
| Blade-only role menu hiding | Filament policies / `visible()` if needed later |
| Single fat “user detail” page | Keep Users + Members split |

---

## 8. Implementation checklist (next PR)

- [ ] Rename `AdminNavigationGroup` labels + reassign `navigationSort` on resources
- [ ] Reorder groups in `AdminPanelProvider` to match §5
- [ ] Replace `AdminOverviewStats` with domain stats + quick links
- [ ] Add default table filter on Upgrade Requests: `PAYMENT_SUBMITTED` / `UNDER_REVIEW`
- [ ] Optional: rename nav labels (“Upgrade Requests” → “Applications” if you want closer GrandBank wording)
- [ ] Optional: Users table default filter `Administrators` for GrandBank “Manage Admin(s)” parity

See **`ADMIN_PANEL_SCREEN_MAP.md`** for per-screen UI field inventory.
