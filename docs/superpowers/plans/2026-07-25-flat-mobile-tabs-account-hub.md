# Flat 4-tab mobile bar + Account hub

**Date:** 2026-07-25  
**Status:** Plan only — not built yet  
**Goal:** Kill the big center button. Use 4 equal tabs. Put Profile + Settings stuff behind an **Account** tab.

---

## 1. Your idea (plain English)

Today the bottom bar looks like this:

```
[ Home ] [ Deposits ]   ( BIG + BUTTON )   [ Profile ]
                         opens a menu
```

You want:

```
[ Home ] [ Deposits ] [ Upgrades ] [ Account ]
         ← four equal tabs, no floating center button →
```

- **No more** giant center menu button  
- **No more** Profile as its own tab  
- **Account** tab = a simple list page where people open Profile, password, appearance, and other “me / my account” things  

Money work stays on the big tabs. “Me” work lives under Account.

---

## 2. Rules we already have (these make the build easy)

From portal UI rules + `config/portal-theme.php`:

| Rule | How it helps |
|------|----------------|
| Bottom bar is **config**, not hard-coded | Change `mobile_nav.variant` to `flat` and rewrite `items` in one file |
| Bar only on **primary** screens | Account hub = show bar. Password / appearance forms = hide bar (focused) |
| Don’t invent new UI twice | Reuse `PortalLayout`, list rows, settings layout that already exists |
| Don’t hardcode labels | Keep titles in config + i18n (`nav.*`) |
| No sideways page scroll | Flat bar already fits; just drop FAB clearance quirks if needed |

**Main file to edit:** `config/portal-theme.php` → `mobile_nav`  
**UI file:** `resources/js/components/portal/portal-mobile-nav.tsx` (flat mode already exists)

---

## 3. Lego pieces (what we build / move)

Think of tabs as bricks. Each brick opens one “room.”

```
┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐
│   HOME   │  │ DEPOSITS │  │ UPGRADES │  │ ACCOUNT  │
│  brick   │  │  brick   │  │  brick   │  │  brick   │
└────┬─────┘  └────┬─────┘  └────┬─────┘  └────┬─────┘
     │             │             │             │
     ▼             ▼             ▼             ▼
  Dashboard     Deposits      Upgrades     Account hub
  (already)     (already)     (already)    (NEW list page)
                                                   │
                    ┌──────────────────────────────┼────────────────┐
                    ▼                              ▼                ▼
                 Profile                    Account settings    Appearance
              (/profile)                   (/settings/…)      (/settings/…)
```

**What leaves the bar:** Profile tab, FAB button, FAB popup menu  
**What enters the bar:** Upgrades (was inside the FAB menu), Account  
**What moves under Account:** Profile, Settings, Appearance (and maybe Receipts later)

---

## 4. Mid-fi — before / after

### Before (today)

```
┌─────────────────────────────┐
│  page content…              │
│                             │
├──────┬──────╥══════╥───┬────┤
│ Home │ Dep. ║  +   ║Pro│    │  ← fat center button
└──────┴──────╨══════╨───┴────┘
                 │
                 ▼
           popup grid:
           Upgrades · Receipts · Settings
```

### After (proposed)

```
┌─────────────────────────────┐
│  page content…              │
│                             │
├──────┬──────┬──────┬────────┤
│ Home │ Dep. │ Upg. │Account │  ← 4 equal tabs
└──────┴──────┴──────┴────────┘
```

### Account hub (mid-fi list)

```
┌─────────────────────────────┐
│ Account                     │
│                             │
│  ○  Profile            ›    │  → /profile
│  ○  Login & security   ›    │  → /settings/password
│  ○  Appearance         ›    │  → /settings/appearance
│  ○  Upgrade proofs     ›    │  → /receipts (if flag on)
│                             │
│  (optional later)           │
│  ○  Language           ›    │
│                             │
├──────┬──────┬──────┬────────┤
│ Home │ Dep. │ Upg. │Account │  ← bar stays on hub
└──────┴──────┴──────┴────────┘
```

When user opens Profile or Password, **hide** the bottom bar (task mode — same rule as today for settings).

---

## 5. Flow (how a person moves)

```
Open app
   │
   ├─ tap Home ─────────────► Dashboard
   ├─ tap Deposits ─────────► Deposits list
   ├─ tap Upgrades ─────────► Upgrades
   └─ tap Account ──────────► Account hub
                                │
                                ├─ Profile ──► edit member info
                                ├─ Security ─► password
                                └─ Appearance ► theme / look
```

Bell on Home stays as today (drawer). Not a tab.

---

## 6. Build steps (small, in order)

1. **Config** — set `mobile_nav.variant` = `flat`  
   Four items only: home, deposits, upgrades, account (all `placement` unused or same — flat ignores left/right)

2. **Account hub page** — simple list of links (new Inertia page + route, or lighten Profile into a hub — prefer **new hub** so Profile form stays focused)

3. **Show bar on Account hub** — add its component name to `visible_on_components`  
   Keep settings forms **off** the list (bar hidden)

4. **i18n** — `nav.account` = “Account” (en + es)

5. **Desktop** — sidebar unchanged (already has Profile + settings).

6. **Tests** — theme unit test for nav keys; Account hub feature tests

7. **Cleanup** — FAB path remains in `PortalMobileNav` for `variant=fab` rollback via env

---

## 7. Decisions (locked)

**A.** Label: **Account**  
**B.** List v1: Profile · Login & security · Appearance · Upgrade proofs (flag) · Account settings  
**C.** Desktop: **no change**

---

## 9. Done looks like

- Phone bottom bar has **exactly 4** equal tabs, **no** center + button  
- Tapping Account opens a list; Profile is **not** a tab  
- Deposit / upgrade paths still one tap from the bar  
- Settings / profile forms still full-screen (bar hidden)  
- Profile has mobile “Back to Account”

---

**Status:** Implemented 2026-07-25
