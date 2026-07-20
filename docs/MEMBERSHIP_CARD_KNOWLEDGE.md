# Membership Card & Platform Knowledge

> Compiled from internal design discussions and industry research (July 2026).  
> Use this as the reference for tier cards, member identity, events, and professional membership UX.

**Sources:** [Claude share — User vs member distinction](https://claude.ai/share/5bf1300d-44ca-4e01-a0ba-9c9587ed3247), Soho House, Ticket Fairy, Greet, Join It, Raklet, Bricqs, PMPro, and wallet-pass guides.

---

## Table of contents

1. [Terminology (User vs Member)](#1-terminology-user-vs-member)
2. [What Zamlara already has](#2-what-zamlara-already-has)
3. [What we still need to build](#3-what-we-still-need-to-build)
4. [How professional membership platforms work](#4-how-professional-membership-platforms-work)
5. [Member logic & user journeys](#5-member-logic--user-journeys)
6. [Tier & badge system design](#6-tier--badge-system-design)
7. [Physical & digital card design](#7-physical--digital-card-design)
8. [QR verification & event access](#8-qr-verification--event-access)
9. [Meet-and-greet & VIP access patterns](#9-meet-and-greet--vip-access-patterns)
10. [UX: how members should *feel*](#10-ux-how-members-should-feel)
11. [Wallet passes (Apple / Google)](#11-wallet-passes-apple--google)
12. [Onboarding, verification & trust](#12-onboarding-verification--trust)
13. [Copy & compliance guardrails](#13-copy--compliance-guardrails)
14. [Receipt PDF pattern (already shipped)](#14-receipt-pdf-pattern-already-shipped)
15. [Implementation checklist](#15-implementation-checklist)
16. [References](#16-references)

---

## 1. Terminology (User vs Member)

| Concept | Table | Purpose |
|--------|-------|---------|
| **User** | `users` | Login (email/password), Filament `/admin`, `is_admin` |
| **Member** | `members` | Portal profile: wallet, tier, deposits, upgrades |
| **Admin (Filament)** | `users.is_admin` | Backend staff tools |
| **Admin (Portal API)** | `members.role = admin` | Frontend/API admin actions |

**One-liner:** User = key to the door. Member = who you are inside.

**GrandBank vs Zamlara**

| Idea | GrandBank | Zamlara |
|------|-----------|---------|
| Customer | **User** (one table) | **Member** (profile) + **User** (login) |
| Staff | **Administrator** (separate table) | **User** with `is_admin` |
| Admin panel | Manage Users | Members + Users (not duplication — different entities) |

**Clearer labels (docs/UI only — DB can stay as-is)**

| Current | Suggested label |
|---------|-----------------|
| User | Account / Login account / Staff |
| Member | Profile / Customer |
| `is_admin` | Staff flag |
| Members list (Filament) | Customers |
| Users list (Filament) | Login accounts / Staff |

---

## 2. What Zamlara already has

| Area | Status | Location |
|------|--------|----------|
| Tiers table | ✅ | `tiers` — name, label, price, rank, benefits |
| Default tiers | ✅ | Explorer, Pioneer, Vanguard (`TierSeeder`) |
| Member tier FK | ✅ | `members.tier` → `tiers.name` |
| Badges table | ✅ | `badges` — tier_required, event booking flags |
| Tier change history | ✅ | `tier_change_history` |
| Upgrade flow | ✅ | Upgrade requests + observer/mail patterns |
| Deposit receipts (server PDF) | ✅ | dompdf, store on confirm, email attach, download route |
| Portal glass UI | ✅ | Shared theme, portal components |

**Gaps (not built yet)**

- Digital membership card UI (dashboard + portrait front/back)
- QR / verify token + public verify endpoint
- Tier auto-recalc from lifetime deposits (observer)
- Events / meet-and-greet booking module
- Wallet pass export (Apple / Google)
- Print-ready card PDF (85.6×54mm)
- Member-facing “benefits by tier” page tied to real deliverables
- Staff scan app or Filament check-in flow

---

## 3. What we still need to build

### Phase A — Identity card (MVP)

- [ ] `members.verify_token` (signed random string, generated once per tier unlock)
- [ ] `GET /verify/{token}` — public, minimal payload (name, avatar, tier, active/expired)
- [ ] QR encodes verify URL only — never raw financial data
- [ ] React: dashboard **landscape** card (avatar + tier chip)
- [ ] React: **portrait** physical card — front (identity) / back (QR + legal line + support)
- [ ] Tier-up notification email with card context (reuse mail patterns)
- [ ] Filament: regenerate token, revoke card, view verify logs

### Phase B — Progression & feel

- [ ] Single `computeTier(Member)` from **lifetime confirmed deposit total** (monotonic — never demote on withdrawal)
- [ ] `DepositObserver` (or shared service) calls tier recalc on confirm — same pattern as receipt PDF
- [ ] Dashboard: tier ladder + progress bar (“$X / $Y to next tier”)
- [ ] Profile: badge wall — locked tiers desaturated + lock, current highlighted
- [ ] Unlock animation (card flip or brief glow) on tier change
- [ ] Every locked tier shows **one** next action — no vague “keep engaging”

### Phase C — Events & access

- [ ] `events` + `event_registrations` (capacity, tier gate, time slots)
- [ ] Registration creates scannable pass (unique QR per registration, not per member card)
- [ ] Staff scan UI: validate against live DB, first-scan-wins, manual fallback by name/email
- [ ] Zone permissions (general / VIP / backstage) — reference Ticket Fairy backstage model
- [ ] Post-event: photo delivery or recap email (optional)

### Phase D — Polish & distribution

- [ ] Print export: front/back PDF at 85.6×54mm, 300dpi
- [ ] Apple Wallet / Google Wallet pass (via PassKit + Google Wallet API or abstraction vendor)
- [ ] Location surfacing (Apple: geofence near venue — optional)
- [ ] Terms / FAQ: wallet withdraw rules, what tier unlocks, what “permit” means concretely

---

## 4. How professional membership platforms work

### Soho House–style private clubs

- **Application-first:** ~15 min application, photo, interests, occupation; committee review ([Soho House membership](https://www.sohohouse.com/en-us/membership)).
- **Tier = access scope, not wallet balance:** Local House vs Every House vs Cities Without Houses — flat annual fee per tier, not “more deposit = higher status” ([Trillionaire Daily playbook](https://www.trillionairedaily.com/guides/clubs/how-to-join-soho-house-application-playbook)).
- **Experiences over assets:** gyms, spas, 2400+ monthly events, guest passes, bedroom rates — benefits are **named and schedulable**.
- **Exclusivity mechanics:** selective caps, waitlists, under-27 pricing — status comes from **admission + renewal**, not account balance.
- **Digital layer:** app for booking, events, member directory — card is identity; platform is operations.

**Lesson for Zamlara:** Pair deposit-funded tiers with **concrete, bookable benefits** (events, guest passes, priority support). Status without deliverables reads hollow.

### Loyalty / progression platforms (Bricqs, PMPro)

- **3–5 tiers max** — more dilutes meaning ([Bricqs progression guide](https://bricqs.co/guides/progression-systems)).
- **Lifetime totals, not spendable balance** — redemption/withdrawal must not demote tier ([Bricqs tier API](https://bricqs.co/guides/build/concepts/progression/tier)).
- **Continuous evaluation** — tier updates immediately after qualifying deposit, not nightly cron.
- **Tier drives UX, not authorization alone** — billing/entitlements stay separate; tier is chip, benefits page, hints.
- **Gamification ≠ paid level** — engagement rank (New → Veteran) is optional and separate from paid tier ([PMPro gamification](https://www.paidmembershipspro.com/add-gamification-to-your-membership-site/)).
- **One mechanic at launch** — progress bar OR badge wall OR unlock animation; add layers after the first sticks.

### Digital membership cards (Join It, Raklet)

- Card shows: name, member ID, tier, expiry/status, **scannable QR**.
- **Dynamic verification:** scan hits live URL → DB check → allow/deny ([Join It guide](https://joinit.com/comprehensive-guide-to-digital-membership-cards)).
- **Wallet-native:** add to Apple/Google Wallet without forcing a custom app ([MembershipAnywhere](https://membershipanywhere.com/apple-wallet-vs-google-wallet-for-membership-cards-what-orgs-need-to-know/)).
- **Staff briefing:** ask members to raise screen brightness; use org scan app, not generic QR reader ([Raklet](https://www.raklet.com/blog/create-digital-membership-cards-for-your-members-with-raklet/)).

---

## 5. Member logic & user journeys

### Account states

```
Visitor → Register (User) → Member profile created → INACTIVE
  → Deposit / upgrade path → ACTIVE (tier assigned)
  → Tier increases (monotonic) → Card + verify token issued/rotated
  → Event register (if tier allows) → Registration QR (one-time use per event)
```

| State | Portal access | Card | Events |
|-------|---------------|------|--------|
| User only (no member) | Auth/settings only | None | None |
| Member INACTIVE | Limited (deposit CTA) | Preview locked | None |
| Member ACTIVE (Explorer+) | Full portal | Landscape preview + portrait card | Tier-gated |
| Staff (`users.is_admin`) | Filament | N/A | Admin tools |
| Portal admin (`members.role=admin`) | Portal + admin API | Same as member | Admin override |

### Tier unlock logic (recommended)

```text
Input:  lifetime_confirmed_deposits (sum of confirmed deposit amounts)
Source: tiers table — min_deposit threshold per rank (add column) OR use existing price as threshold
Rule:   highest tier where lifetime_total >= min_deposit
Update: on deposit confirm (DepositObserver), after receipt PDF store
History: tier_change_history (already exists)
Notify: UpgradeStatusMail / new TierReachedMail + optional card attachment
```

**Do not** tie tier to current wallet balance — only **lifetime confirmed** inflows.

### Withdrawals

- Withdrawals reduce spendable balance but **must not** lower tier (monotonic lifetime rule).
- Copy must say clearly: “Your tier reflects total membership funding to date; withdrawals do not reduce earned status.”

### User vs member operations

| Action | Acts on |
|--------|---------|
| Login, password, 2FA | User |
| Wallet, deposits, tier, card, events | Member |
| Filament admin | User.is_admin |
| Portal admin API | Member.role |

---

## 6. Tier & badge system design

### Recommended ladder (align with brand or extend seeder)

Example naming — map to existing Explorer / Pioneer / Vanguard or extend:

| Rank | Name | Unlock signal | Feel |
|------|------|---------------|------|
| 1 | Explorer / Silver | Entry deposit or upgrade | Onboarding |
| 2 | Pioneer / Gold | Mid lifetime total | Momentum |
| 3 | Vanguard / Platinum | High lifetime total | Established |
| 4 | VIP | Top threshold + optional invite | Rare |
| 5 | Black | Highest threshold / invite-only | Aspirational |

Use **one metric** at launch (lifetime deposits). Add upgrades or tenure later.

### Badge vs tier

- **Tier** — progression level (member.tier).
- **Badge** — entitlement package (`badges.allows_event_booking`, `allows_guest_pass`).
- Assign badge when tier crosses `badges.tier_required`.

### Data model additions (suggested)

```text
tiers.min_deposit          decimal  — threshold for auto tier (nullable if upgrade-only)
members.verify_token       string   — unique, rotatable
members.verify_token_at    timestamp
members.card_issued_at     timestamp
event_registrations        — member_id, event_id, qr_token, scanned_at, status
verify_scans               — audit log (token, ip, staff_user, result)
```

---

## 7. Physical & digital card design

### Two surfaces (do not merge)

| Surface | Orientation | Contents | Purpose |
|---------|-------------|----------|---------|
| **Dashboard card** | Landscape | Avatar, name, tier chip, progress | Personal preview — user sees daily |
| **Physical / permit card** | Portrait | Front: identity; Back: QR + legal | Shown to hosts, partners, door staff |

### Front (portrait) — identity at a glance

- Small corner wordmark (tracked caps — SpaceX/Tesla style)
- Tier icon + tier name (one accent color, used once)
- Member name + plain member ID (no masking — not a payment card)
- Member-since date
- **No QR on front**

### Back (portrait) — function

- QR → `https://{app}/verify/{token}`
- One-line usage / legal statement
- Support contact
- Optional: barcode fallback

### Visual craft (premium physical card)

References: Amex Centurion, HSBC metal, corporate ID badges.

- Dark base: `rgba(20,20,25,0.6)` + blur + subtle noise texture
- Border: 1px gradient (`border-image`) for edge-lit look
- Chip mark: small gold/silver gradient rect (decorative on digital card)
- Black tier: all-black + faint monochrome emboss — no loud gold
- Micro-interaction: hover sheen (CSS mask + moving gradient)
- Monospace for ID numbers
- Real member fields bound from props — never placeholder text in production

### Dimensions

- Standard ID-1: **85.6 × 53.98 mm** (portrait: 53.98 × 85.6 mm)
- Print export: **300 dpi** PDF or PNG pair (front/back)

---

## 8. QR verification & event access

### Member card QR (persistent)

| Principle | Implementation |
|-----------|----------------|
| One token per member (rotate on tier change or security event) | `verify_token` column |
| QR encodes URL only | `/verify/{token}` |
| Public response is minimal | name, avatar, tier, status — **no** wallet, deposits, email |
| Live check | Every scan hits DB — expired/revoked denies even with screenshot |

### Event ticket QR (per registration)

| Principle | Implementation |
|-----------|----------------|
| Unique per registration | UUID or signed JWT in QR |
| First scan wins | Mark `scanned_at`; duplicate → deny ([Peasy QR](https://peasyqr.com/guides/event-ticket-qr-codes-guide/)) |
| Sub-500ms validation | Preload attendee list for offline fallback |
| Manual fallback | Search by name, email, member ID |
| Tier / zone encoded server-side | VIP zone ≠ general admission |

### Security checklist

- [ ] Cryptographic signature or server-side-only validation (no forgeable static payloads)
- [ ] Rate-limit verify endpoint
- [ ] Audit log every scan
- [ ] Staff training: brightness, retry, escalate to manual lookup
- [ ] Optional: rotating QR in app every 30s for high-risk events (screenshot resistance)

---

## 9. Meet-and-greet & VIP access patterns

How dedicated platforms operate ([Ticket Fairy](https://www.ticketfairy.com/event-ticketing/artist-meet-greet-ticketing-system), [Greet](https://greet.live/), [Meet Fans](https://www.meetfans.com/security)):

### Scheduling

- Time slots with duration, capacity, buffer between sessions
- Booking = payment or tier entitlement consumed
- Confirmation email/SMS with slot time + digital pass

### Identity at the door

- Multi-step where risk warrants it: registration ID → booking selfie match → at-door ID + signature
- For Zamlara MVP: member card verify + optional staff visual check of avatar
- Group photo or check-in log for dispute protection (organizer-side)

### Package contents (typical)

- Personal meet window (1–4 people per slot)
- Professional photo delivery (email within minutes)
- Autograph / merch / early access — **listed explicitly per event**

### Backstage / zone access ([Ticket Fairy backstage](https://www.ticketfairy.com/event-ticketing/backstage-pass-management-software))

- Digital pass with QR, expiry, zone permissions
- Real-time revoke (security)
- Dashboard: who is in which zone now

### Zamlara mapping

| Pro platform feature | Zamlara equivalent (to build) |
|----------------------|-------------------------------|
| Time slot booking | `events` + registrations |
| Tier-gated purchase | Check `member.tier` rank >= event.min_tier |
| QR check-in | Registration QR + staff scan page |
| Photo delivery | Manual upload + notification (phase 2) |
| ID verification | Progressive: email verify → tier card → event step-up if needed |

---

## 10. UX: how members should *feel*

### Design principles (Apple-style simplicity)

1. **One clear next step** — always visible (e.g. “$2,000 to Pioneer”).
2. **Never a dead end** — locked tier → single CTA (“Deposit $X” or “Complete upgrade”).
3. **Curiosity over exclusion** — locked cards dimmed but visible, not hidden.
4. **Celebrate unlock** — brief animation + email; highest ROI polish moment.
5. **Consistency** — same typography and layout across tiers; only accent/glow changes.
6. **Mobile-first** — card fits viewport; no horizontal scroll ([portal UI rules](../AGENTS.md)).

### Progression UI patterns

- **Ladder** — current tier glows; next tier one step up; future tiers named ([Bricqs](https://bricqs.co/guides/progression-systems)).
- **Progress bar** — Zeigarnik effect: “$3,000 / $5,000” beats “Platinum: locked”.
- **Badge wall** — all tiers; current highlighted; locked desaturated + lock icon.
- **Dashboard chip** — icon + tier next to name everywhere.

### Gamification — start small

Launch with **one** of:

- Progress bar to next tier, OR
- Badge wall on profile, OR
- Welcome “first deposit” milestone

Add streaks, challenges, engagement ranks later. Never conflate engagement rank with paid tier.

### Emotional targets by tier

| Tier | Member should feel |
|------|-------------------|
| Entry | Welcomed, clear path forward |
| Mid | Momentum, visible progress |
| Top | Earned, confident showing card |
| Black / VIP | Rare, understated — restraint signals status |

### Copy tone

- **Factual and specific** — “Quarterly member dinner — Lagos, Q3” not “access to influential people”.
- **Confident, not hype** — SpaceX/Tesla: engineering product, not startup poster.
- **Permit language** — “Member credential verified at entry” not “skip all checks”.

---

## 11. Wallet passes (Apple / Google)

When ready ([Brandmovers](https://blog.brandmovers.com/mobile-wallet-loyalty-apple-wallet-google-wallet-and-the-death-of-the-physical-loyalty-card), [Regulr](https://regulr.ai/blog/apple-wallet-vs-google-wallet-for-business)):

- Issue **both** `.pkpass` (Apple) and Google Wallet object from one backend event.
- Trigger pass update on: tier change, expiry, status revoke (webhook/API).
- Distribution: post-enrollment button on portal (highest conversion) > email link > QR.
- Push: utility only (tier changed, event tomorrow) — not marketing spam.
- **No custom app required** for the card itself.
- Optional: geofence — pass surfaces on lock screen near venue (Apple stronger here).

---

## 12. Onboarding, verification & trust

Private communities treat verification as **product**, not checkbox ([MyIncSocial](https://myincsocial.com/member-verification-best-practices/)):

### Progressive gating

1. Minimal signup (email + password) → User
2. Member profile + basic fields → pending/low access
3. First deposit or upgrade confirmed → ACTIVE + tier
4. Step-up verification only for high-risk actions (host event, large withdrawal, VIP register)

### Application flow (if moving toward Soho House model)

- Photo, interests, occupation, intent
- Committee or staff review queue in Filament
- Pending = **real restriction** — not full access with a label
- Auto-confirm email with timeline (“reviewed within 3–5 days”)
- Accept → payment → welcome pack; reject → graceful alternative path

### Trust badges (distinct, not one vague “verified”)

- Email confirmed
- Member active (paid tier)
- Event check-in history (optional)
- Staff / host role (separate)

---

## 13. Copy & compliance guardrails

From product review in source conversation — keep language deliverable:

| Avoid (vague) | Prefer (specific) |
|---------------|-------------------|
| Access to influential people | Named events, dates, registration flow |
| Without facing questioning | Streamlined member check-in with standard security |
| Deposit unlocks status alone | Deposits fund membership; tier reflects participation level |
| Investment / trading adjacency | Membership benefits, events, community operations |

Requirements for trustworthy positioning:

- **Withdrawals** allowed and documented
- **Benefits** tied to ops you can run (events, support tiers, guest passes)
- **Wallet** described as membership funding, not ROI
- **Terms / FAQ** on verify page and deposit flows

---

## 14. Receipt PDF pattern (already shipped)

Reference implementation for “generate once, reuse everywhere”:

| Step | Detail |
|------|--------|
| Package | `barryvdh/laravel-dompdf` |
| Template | `resources/views/receipts/deposit.blade.php` — plain HTML/CSS |
| Generate | `DepositObserver` on confirm → `storage/app/receipts/{reference}.pdf` |
| Email | `DepositStatusMail::attachments()` |
| Download | `GET /deposits/{deposit}/receipt` (id route — refs contain slashes) |
| Non-confirmed | Stream fresh PDF; confirmed = stored file |
| Tests | 18 passing — ownership, attachment count, no regen |

**Reuse this pattern** for membership card PDF export and tier-up emails.

---

## 15. Implementation checklist

### Backend

- [ ] Add `min_deposit` to tiers (or document price-as-threshold convention)
- [ ] `MemberTierService::recalculate(Member)` — lifetime deposits, monotonic
- [ ] Hook recalc in `DepositObserver` after confirm
- [ ] `verify_token` generation + rotation policy
- [ ] `VerifyController` — public minimal JSON/HTML
- [ ] `verify_scans` audit table
- [ ] Events + registrations schema (phase C)
- [ ] PassKit / Google Wallet (phase D)

### Frontend (portal)

- [ ] `MembershipCardLandscape` — dashboard
- [ ] `MembershipCardPortrait` — front/back
- [ ] `TierLadder` + `TierProgressCard`
- [ ] Profile badge wall
- [ ] Benefits page from `tiers.benefits` props — no hardcoded tier names
- [ ] Unlock animation on tier change (Inertia flash or websocket later)
- [ ] Mobile: bottom bar on list pages only (`config/portal-theme.php`)

### Filament / staff

- [ ] Event CRUD + attendee export
- [ ] Scan/check-in page (or API for dedicated device)
- [ ] Member: view card, rotate token, revoke
- [ ] Tier thresholds editable without code deploy

### Docs & legal

- [ ] `TERMINOLOGY.md` (User/Member/Staff)
- [ ] FAQ: wallet, tier, card verify, withdrawals
- [ ] Event terms template

---

## 16. References

| Topic | Link |
|-------|------|
| Source conversation | https://claude.ai/share/5bf1300d-44ca-4e01-a0ba-9c9587ed3247 |
| Soho House membership | https://www.sohohouse.com/en-us/membership |
| Soho House application tiers | https://www.trillionairedaily.com/guides/clubs/how-to-join-soho-house-application-playbook |
| Digital membership cards | https://joinit.com/comprehensive-guide-to-digital-membership-cards |
| Event QR security | https://peasyqr.com/guides/event-ticket-qr-codes-guide/ |
| QR ticketing software | https://www.qrstuff.com/feeds/blog/qr-code-event-ticketing-software-real-time-attendance-2025-2026 |
| Raklet check-in | https://www.raklet.com/blog/create-digital-membership-cards-for-your-members-with-raklet/ |
| Progression systems | https://bricqs.co/guides/progression-systems |
| Tier API patterns | https://bricqs.co/guides/build/concepts/progression/tier |
| Membership tier UX | https://crossnseas.com/user-experience-in-membership-tiers-design-principles-that-drive-engagement/ |
| Gamification (PMPro) | https://www.paidmembershipspro.com/add-gamification-to-your-membership-site/ |
| Meet & greet platform | https://www.ticketfairy.com/event-ticketing/artist-meet-greet-ticketing-system |
| Backstage / zone passes | https://www.ticketfairy.com/event-ticketing/backstage-pass-management-software |
| Greet (1:1 fan calls) | https://greet.live/ |
| Meet Fans security | https://www.meetfans.com/security |
| Apple/Google Wallet | https://membershipanywhere.com/apple-wallet-vs-google-wallet-for-membership-cards-what-orgs-need-to-know/ |
| Wallet loyalty integration | https://blog.brandmovers.com/mobile-wallet-loyalty-apple-wallet-google-wallet-and-the-death-of-the-physical-loyalty-card |
| Member verification | https://myincsocial.com/member-verification-best-practices/ |
| Application forms | https://orbitforms.ai/blog/application-forms-for-membership-sites |
| Privacy-first verify | https://verify.top/build-a-privacy-first-verification-flow |

---

*Last updated: 2026-07-20*
