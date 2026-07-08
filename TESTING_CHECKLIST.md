# Zamlara — Manual & Automated Testing Checklist

Use this list to verify critical paths before release. Check off items as they pass.

Legend: `[ ]` pending · `[x]` passed

---

## 1. Auth / gate separation

Filament (`users.is_admin`) and portal admin API (`members.role === admin`) are separate gates.

- [x] Staff user with `is_admin = true` and **no** linked `Member` row can access Filament (`/admin`)
- [x] Same Filament-only staff user receives **403** on portal admin API routes (e.g. `GET /api/admin/members`)
- [x] Staff user with linked `Member` row where `role = admin` can access both Filament and portal admin API
- [x] Non-admin user (`is_admin = false`) cannot access Filament (`/admin` redirects or 403)
- [x] Member with `role = member` receives **403** on portal admin API routes even if authenticated via Sanctum/session

---

## 2. Filament CRUD

Admin panel resources under `/admin`.

### Tiers

- [x] Create tier with name, label, price, rank, benefits, and `is_active`
- [x] Edit tier fields and confirm changes persist
- [x] Delete tier (or confirm delete is blocked when members reference it)

### Badges

- [x] Create badge with name, `tier_required`, description, and permission toggles
- [x] Edit badge and confirm changes persist
- [x] Delete badge (or confirm delete is blocked when assigned to members)

### Members

- [x] Create member with email, name, tier, role, status, clearance, and optional linked user
- [x] Edit member tier, role, status, badge, and user link
- [x] Delete member (or confirm expected constraints)
- [x] Changing member `tier` auto-updates `display_level` to the tier's `label`

---

## 3. Upgrade flow

End-to-end member upgrade and admin review.

- [x] Member can submit upgrade request when `upgrade_enabled` is true
- [x] Submit is rejected when `upgrade_enabled` is false
- [x] Member can upload payment receipt for an eligible upgrade request
- [x] Admin can **accept** a pending receipt via Filament relation manager or API
- [x] Admin can **reject** a pending receipt via Filament relation manager or API
- [x] Accepting receipts recomputes `amount_paid` but **never** auto-sets status to `APPROVED` when amount reaches total
- [x] Partial payment sets status to `PARTIALLY_PAID` when accepted amount is below `total_amount`
- [x] Admin manually setting upgrade status to `APPROVED` writes a `tier_change_history` row
- [x] Manual approve updates the member's `tier` to `to_tier`

---

## 4. Feature flags

Global flags and per-member overrides.

- [x] Resolved flag value matches global `enabled` when no member override exists
- [x] Member override `enabled` value wins over global flag when override is set
- [x] Clearing member override restores global flag value
- [x] Admin can set and clear overrides via API or Filament relation manager

---

## 5. Notifications

Domain events emit in-app notifications.

### Upgrade events

- [x] Status change to `AWAITING_PAYMENT` (or initial submit) creates upgrade notification
- [x] Status change to `UNDER_REVIEW` creates upgrade notification
- [x] Status change to `PARTIALLY_PAID` creates upgrade notification
- [x] Status change to `APPROVED` creates upgrade notification
- [x] Status change to `REJECTED` creates upgrade notification (includes admin notes when provided)
- [x] Admin notes-only update does **not** emit a notification

### Receipt events

- [x] Receipt **accept** creates receipt notification for the member
- [x] Receipt **reject** creates receipt notification for the member (includes admin note when provided)

### Bulk / manual

- [x] Filament bulk notify on members table creates notifications for selected members
- [x] Filament create notification form delivers notification to chosen member
