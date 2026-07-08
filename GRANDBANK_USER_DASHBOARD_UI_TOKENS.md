# GrandBank — User Dashboard UI Tokens

Reference extracted from `C:\xampp\htdocs\grandbank` (frontend user dashboard only — not admin).

**Generated:** 2026-07-08  
**Scope:** Blade user dashboard pages, layouts, CSS/JS theme files, desktop + mobile responsive tokens.

---

## 1. UI stacks

GrandBank runs **two parallel user-dashboard UI systems**:

| Stack | Layout | Pages | Tech |
|-------|--------|-------|------|
| **Modern (primary)** | `resources/views/layouts/dash2.blade.php` | ~30 pages | Tailwind 3.4, Alpine.js, Lucide icons |
| **Legacy** | `resources/views/layouts/dash.blade.php` + `user/sidebar` + `user/topmenu` | ~15 pages | Purpose/Bootstrap theme (`dash2/css/`) |
| **Auth (PIN)** | `resources/views/layouts/auth.blade.php` | PIN page | CDN Tailwind + appearance vars |
| **Standalone** | none | preview transfer/deposit | Inline Tailwind |

**Port target for Zamlara:** modern `dash2` tokens (Graphik + sky/teal palette + responsive shell).

---

## 2. Source files

| File | Role |
|------|------|
| `tailwind.config.js` | Color scales, `shadow-soft`, `max-w-8xl`, `darkMode: 'class'` |
| `resources/css/dashboard.css` | Tailwind entry (`@tailwind`) |
| `resources/css/dashboard-base.css` | Graphik font, page loader, scrollbar |
| `resources/css/dashboard-dark.css` | Dark mode overrides (`html.dark`) |
| `public/css/dashboard.css` | Built CSS bundle |
| `resources/js/dashboard.js` | Alpine, Lucide, theme toggle (`grandbank_theme`) |
| `webpack.mix.js` | Build pipeline (no Vite) |
| `database/migrations/2026_06_29_000002_create_appearance_settings_table.php` | DB-driven theme defaults |
| `app/Http/Middleware/AppearanceSettingsMiddleware.php` | Injects `$appearanceSettings` globally |

---

## 3. Global design tokens (modern / dash2)

### 3.1 Color palette — Tailwind (`tailwind.config.js`)

#### Primary (sky)

| Token | Hex |
|-------|-----|
| primary-50 | `#f0f9ff` |
| primary-100 | `#e0f2fe` |
| primary-200 | `#bae6fd` |
| primary-300 | `#7dd3fc` |
| primary-400 | `#38bdf8` |
| primary-500 | `#0ea5e9` |
| primary-600 | `#0284c7` |
| primary-700 | `#0369a1` |
| primary-800 | `#075985` |
| primary-900 | `#0c4a6e` |

#### Secondary (teal)

| Token | Hex |
|-------|-----|
| secondary-50 | `#f0fdfa` |
| secondary-100 | `#ccfbf1` |
| secondary-200 | `#99f6e4` |
| secondary-300 | `#5eead4` |
| secondary-400 | `#2dd4bf` |
| secondary-500 | `#14b8a6` |
| secondary-600 | `#0d9488` |
| secondary-700 | `#0f766e` |
| secondary-800 | `#115e59` |
| secondary-900 | `#134e4a` |

#### Accent (pink)

| Token | Hex |
|-------|-----|
| accent-50 | `#fdf2f8` |
| accent-100 | `#fce7f3` |
| accent-200 | `#fbcfe8` |
| accent-300 | `#f9a8d4` |
| accent-400 | `#f472b6` |
| accent-500 | `#ec4899` |
| accent-600 | `#db2777` |
| accent-700 | `#be185d` |
| accent-800 | `#9d174d` |
| accent-900 | `#831843` |

#### Semantic / gray (used in templates)

| Usage | Classes |
|-------|---------|
| Page background | `bg-gray-50` → `#f9fafb` |
| Cards / chrome | `bg-white` |
| Borders | `border-gray-100`, `border-gray-200` |
| Body text | `text-gray-900`, `text-gray-700`, `text-gray-600`, `text-gray-500` |
| Success badge | `bg-green-100 text-green-800` |
| Warning badge | `bg-yellow-100 text-yellow-800` |
| Danger badge | `bg-red-100 text-red-800` |
| Info badge | `bg-blue-100 text-blue-500` |

### 3.2 Runtime CSS variables (`layouts/dash2.blade.php`)

Injected on `<html>` from DB `appearance_settings` (defaults below):

| Variable | Default |
|----------|---------|
| `--primary-color` | `#0ea5e9` |
| `--primary-color-dark` | `#0369a1` |
| `--primary-color-light` | `#38bdf8` |
| `--primary-color-lightest` | `#bae6fd` |
| `--secondary-color` | `#14b8a6` |
| `--secondary-color-dark` | `#0f766e` |
| `--secondary-color-light` | `#2dd4bf` |
| `--accent-color` | `#ec4899` |
| `--text-color` | `#111827` |
| `--bg-color` | `#f9fafb` |
| `--sidebar-bg-color` | `#1e293b` |
| `--sidebar-text-color` | `#ffffff` |
| `--card-bg-color` | `#ffffff` |

**Dark mode toggle:** `localStorage` key `grandbank_theme` = `"dark"` → `html.dark` class.

### 3.3 Dark mode tokens (`dashboard-dark.css`)

| Variable | Value |
|----------|-------|
| `--background` | `#09090b` |
| `--foreground` | `#fafafa` |
| `--card` | `#18181b` |
| `--muted` | `#27272a` |
| `--muted-foreground` | `#a1a1aa` |
| `--border` / `--input` | `#27272a` |
| `--ring` | `#3f3f46` |

**Dark shadow override:** `0 1px 0 0 rgba(255,255,255,0.03), 0 8px 24px -8px rgba(0,0,0,0.55)`

**Dark mobile menu (`.mobile-banking-menu`):** bg `#09090b`, border `#27272a`, tiles `#18181b` / hover `#27272a`

### 3.4 Typography

| Source | Value |
|--------|-------|
| Body font (`dashboard-base.css`) | `"Graphik", system-ui, -apple-system, Segoe UI, sans-serif` |
| Loader text | `0.875rem`, `font-weight: 500`, `letter-spacing: 0.05em` |

| Class | Size | Line-height |
|-------|------|-------------|
| text-xs | 12px / 0.75rem | 1rem |
| text-sm | 14px / 0.875rem | 1.25rem |
| text-base | 16px / 1rem | 1.5rem |
| text-lg | 18px / 1.125rem | 1.75rem |
| text-xl | 20px / 1.25rem | 1.75rem |
| text-2xl | 24px / 1.5rem | 2rem |
| text-3xl | 30px / 1.875rem | 2.25rem |

### 3.5 Spacing

| Token / class | Value |
|---------------|-------|
| Main content vertical | `py-6` (1.5rem) |
| Main content horizontal | `px-4 sm:px-6 md:px-8` |
| Card padding | `p-4`, `p-6`, `p-4 sm:p-6` |
| Grid gaps | `gap-3`, `gap-4`, `gap-6` |
| Mobile bottom nav clearance | `pb-16` on `<main>` |
| Sidebar width (desktop) | `md:w-64` (16rem) |

### 3.6 Border radius

| Class | Value |
|-------|-------|
| rounded-sm | 0.125rem |
| rounded | 0.25rem |
| rounded-md | 0.375rem |
| rounded-lg | 0.5rem |
| rounded-xl | 0.75rem |
| rounded-2xl | 1rem |
| rounded-3xl | 1.5rem |
| rounded-full | 9999px |

### 3.7 Shadows

| Token | Value |
|-------|-------|
| shadow-soft (custom) | `0 2px 15px -3px rgba(0,0,0,0.07), 0 10px 20px -2px rgba(0,0,0,0.04)` |
| shadow-sm | `0 1px 2px 0 rgb(0 0 0 / 0.05)` |
| shadow-md | `0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1)` |
| shadow-lg | `0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1)` |
| shadow-xl | `0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1)` |
| shadow-2xl | `0 25px 50px -12px rgb(0 0 0 / 0.25)` |

### 3.8 Breakpoints (Tailwind defaults)

| Prefix | Min-width |
|--------|-----------|
| sm | 640px |
| md | 768px |
| lg | 1024px |
| xl | 1280px |
| 2xl | 1536px |

### 3.9 Max width

| Token | Value |
|-------|-------|
| max-w-8xl | 88rem (1408px) — main content container |
| max-w-7xl | footer container |

### 3.10 Scrollbar (light)

| Part | Value |
|------|-------|
| width/height | 8px |
| track | `#f1f5f9` |
| thumb | `#cbd5e1`, hover `#94a3b8`, radius 4px |

---

## 4. Layout shell — desktop vs mobile (`dash2`)

### 4.1 Desktop (`md:` and up)

| Element | Classes / tokens |
|---------|------------------|
| Sidebar | `hidden md:flex md:w-64`, `bg-white`, `border-r border-gray-200`, `shadow-sm` |
| Logo (sidebar) | `h-10` |
| User card (sidebar) | `bg-gray-50 rounded-xl p-4 shadow-sm border border-gray-100` |
| Avatar | `h-10 w-10 rounded-full border-2 border-primary-100` |
| Header date | `hidden md:flex`, `text-sm text-gray-600`, Lucide `calendar` `h-4 w-4` |
| Balance pill | `hidden md:flex`, `px-3 py-1.5 bg-primary-50 rounded-full`, wallet icon `h-4 w-4` |
| Notification dropdown | `w-80`, `rounded-md shadow-lg`, `max-h-60` list |
| User dropdown | `w-48 rounded-lg shadow-lg` |
| Footer | `hidden md:block`, `border-t border-gray-200`, `py-4` |
| Main padding bottom | `md:pb-0` |

### 4.2 Mobile (below `md`)

| Element | Classes / tokens |
|---------|------------------|
| Header | Logo `h-8`, hamburger `h-6 w-6 text-gray-500` |
| Hidden on mobile | Desktop date, balance pill, sidebar, footer |
| Mobile menu overlay | `fixed inset-0 z-40 md:hidden`, backdrop `bg-black bg-opacity-50 backdrop-blur-sm` |
| Mobile menu panel | `.mobile-banking-menu`, `w-11/12 max-w-md`, `rounded-2xl shadow-2xl p-5` |
| Menu grid | `grid grid-cols-3 gap-3` |
| Menu tile | `.menu-tile aspect-square rounded-xl`, gradient wells, icon well `h-10 w-10 rounded-full bg-white shadow-sm` |
| Tile label | `text-xs font-medium text-gray-700` |
| Bottom nav | `fixed bottom-0 md:hidden z-30`, bar `rounded-t-3xl mx-2 mb-1 shadow-lg border-t` |
| Bottom nav items | icon well `w-10 h-10`, label `text-xs font-medium` |
| Active nav color | `text-primary-600` |
| Inactive nav color | `text-gray-500` |
| Center FAB | `w-16 h-16 rounded-full`, `bg-gradient-to-r from-primary-600 to-primary-800`, `border-4 border-white shadow-lg`, grid icon `h-8 w-8 text-white` |
| Main content | `pb-16` (clears bottom nav) |

### 4.3 Shared chrome tokens

| Element | Value |
|---------|-------|
| Header | `bg-white shadow-sm z-20`, inner `px-4 py-3` |
| Body | `bg-gray-50` |
| Nav active state | `bg-primary-50 text-black` + `border-primary-500` |
| KYC verified | `bg-green-100 text-green-800 rounded-full text-xs` |
| KYC pending | `bg-yellow-100 text-yellow-800` |
| KYC unverified | `bg-red-100 text-red-800` |
| Notification dot | `w-2 h-2 bg-red-500 rounded-full` |

### 4.4 Modal pattern (used on dashboard, transactions)

| Viewport | Behavior |
|----------|----------|
| Mobile | Full-width bottom sheet feel: `translate-y-4`, `w-full max-w-md` |
| Desktop (`sm:`+) | Centered: `sm:align-middle sm:max-w-lg sm:w-full sm:p-6` |
| Shared | `rounded-xl shadow-xl`, overlay `bg-gray-500 bg-opacity-75` |

---

## 5. Page inventory — user dashboard

Route prefix: `/dashboard/*` (from `routes/user.php`).

### 5.1 Modern layout (`dash2`)

| Route | View | Desktop tokens | Mobile tokens |
|-------|------|----------------|---------------|
| `/dashboard` | `user/dashboard.blade.php` | Stats bar `hidden lg:grid grid-cols-4 gap-4`; main `lg:grid-cols-3`; quick actions `md:grid-cols-4` | Stats hidden; `grid-cols-1`; quick actions `grid-cols-2`; balance actions `sm:hidden` vs `hidden sm:flex` |
| `/dashboard/account-settings` | `user/profile.blade.php` | `lg:grid-cols-12`, sidebar `lg:col-span-4`, form `lg:col-span-8`, fields `md:grid-cols-2 gap-5` | Single column stack |
| `/dashboard/editpass` | `user/editpass.blade.php` | Standard dash2 content card | Same |
| `/dashboard/accounthistory` | `user/transactions.blade.php` | Header `md:flex-row md:items-center md:justify-between` | Header stacks `flex-col`, `mt-4 md:mt-0` |
| `/dashboard/deposits` | `user/deposits.blade.php` | Standard cards | Standard |
| `/dashboard/payment` | `user/payment.blade.php` | Standard cards | Standard |
| `/dashboard/localtransfer` | `user/localtransfer.blade.php` | Form grids `md:grid-cols-2` | Single column |
| `/dashboard/internationaltransfer` | `user/international.blade.php` | Form grids `md:grid-cols-2` | Single column |
| `/dashboard/code1verification` | `user/code1.blade.php` | Centered verification card | Same |
| `/dashboard/verificationcode2` | `user/code2.blade.php` | Centered verification card | Same |
| `/dashboard/verification3code` | `user/code3.blade.php` | Centered verification card | Same |
| `/dashboard/otpview` | `user/otp.blade.php` | OTP form card | Same |
| `/dashboard/verify-account` | `user/verify.blade.php` | CTA row `sm:justify-start` | `justify-center`, `md:text-left` |
| `/dashboard/kyc-form` | `user/verification.blade.php` | Fields `md:grid-cols-2 gap-4` | Single column |
| `/dashboard/support` | `user/support.blade.php` | Submit `md:w-auto` | Submit `w-full` |
| `/dashboard/notifications` | `user/notifications/index.blade.php` | List cards full width | Same |
| `/dashboard/loan` | `user/loan.blade.php` | Form cards | Same |
| `/dashboard/viewloan` | `user/loans.blade.php` | Table/cards | Same |
| `/dashboard/cards` | `user/cards/index.blade.php` | Card grid | Stacked |
| `/dashboard/cards/apply` | `user/cards/apply.blade.php` | Form layout | Stacked |
| `/dashboard/cards/{card}` | `user/cards/view.blade.php` | Detail + actions | Stacked |
| `/dashboard/cards/{card}/transactions` | `user/cards/transactions.blade.php` | Table | Scroll/stack |
| `/dashboard/irs-refund` | `user/irs-refund/index.blade.php` | Hero + cards | Stacked |
| `/dashboard/irs-refund/filing-id` | `user/irs-refund/filing-id.blade.php` | Form `md:grid-cols-2` | Single column |
| `/dashboard/irs-refund/track` | `user/irs-refund/track.blade.php` | Status cards | Stacked |

### 5.2 Legacy layout (`dash` — Purpose theme)

| Route | View | Notes |
|-------|------|-------|
| `/dashboard/withdrawals` | `user/withdrawals.blade.php` | Bootstrap sidenav + topmenu |
| `/dashboard/withdraw-funds` | `user/withdraw.blade.php` | Legacy |
| `/dashboard/transfer-funds` | `user/transfer.blade.php` | Legacy |
| `/dashboard/tradinghistory` | `user/thistory.blade.php` | Legacy |
| `/dashboard/buy-plan` | `user/mplans.blade.php` | Legacy |
| `/dashboard/myplans/{sort}` | `user/myplans.blade.php` | Legacy |
| `/dashboard/plan-details/{id}` | `user/plandetails.blade.php` | Legacy |
| `/dashboard/referuser` | `user/referuser.blade.php` | Legacy |
| `/dashboard/subtrade` | `user/subtrade.blade.php` | Legacy |
| `/dashboard/asset-balance` | `user/asset.blade.php` | Legacy |
| `/dashboard/swap-history` | `user/crypto-transaction.blade.php` | Legacy |
| `/dashboard/courses` | `user/membership/courses.blade.php` | Legacy |
| `/dashboard/course-details/{course}/{id}` | `user/membership/courseDetails.blade.php` | Legacy |
| `/dashboard/my-courses` | `user/membership/my-course.blade.php` | Legacy |
| `/dashboard/course-details/{id}` | `user/membership/mycourse-details.blade.php` | Legacy |
| `/dashboard/learning/{lesson}/{course?}` | `user/membership/watchlesson.blade.php` | Legacy |
| `/dashboard/trade-signals` | `user/signals/subscribe.blade.php` | Legacy |
| `/dashboard/manage-account-security` | `profile/show.blade.php` | Legacy 2FA page |

**Legacy Purpose tokens (`dash2/css/purpose.css`):**

| Token | Value |
|-------|-------|
| --primary | `#ff5630` |
| --secondary | `#eff2f7` |
| --success | `#36b37e` |
| --info | `#00b8d9` |
| --warning | `#ffab00` |
| --danger | `#ff5630` |
| --dark | `#273444` |
| body bg | `#f8f8fb` |
| body text | `#8492a6` |
| font | `Nunito, sans-serif` |
| Bootstrap breakpoints | sm 576, md 768, lg 992, xl 1200 |

### 5.3 Other layouts

| Route | View | Layout |
|-------|------|--------|
| `/dashboard/pin` | `user/pin.blade.php` | `layouts.auth` — keypad `md:hidden` vs `hidden md:block` |
| `/dashboard/previewtransfer` | `user/preview.blade.php` | Standalone — `px-4 sm:px-6 lg:px-8`, grids `md:grid-cols-2` |
| `/dashboard/previewdeposit` | `user/preview-deposit.blade.php` | Standalone — same padding pattern |

### 5.4 Broken / missing views (skip for port)

| Route | Issue |
|-------|-------|
| `/dashboard/accountdetails` | View `user.updateacct` missing |
| `/dashboard/notification` | Controller method missing |
| `/dashboard/previewinternationaltransfer` | Controller method missing |

---

## 6. Recurring page-level UI patterns

### 6.1 Dashboard home (`dashboard.blade.php`)

| Component | Desktop | Mobile |
|-----------|---------|--------|
| Stats summary | `hidden lg:grid grid-cols-4 gap-4 mb-6` | Hidden |
| Main grid | `grid-cols-1 lg:grid-cols-3 gap-6` | Single column |
| Balance card span | `lg:col-span-2` | Full width |
| Quick action tiles | `grid-cols-2 md:grid-cols-4 gap-4` | 2 columns |
| Tile style | `menu-tile p-4 rounded-xl bg-gradient-to-br from-{color}-50 to-{color}-100 border` | Same |
| Icon well | `menu-tile-icon w-12 h-12 rounded-full` | Same |
| Credit card display | `grid-cols-1 md:grid-cols-2 gap-6` | Stacked |
| Custom breakpoint | `@media (max-width: 640px)` inline styles | Card scaling |

### 6.2 Quick-action tile color map

| Action | Gradient | Border | Icon color |
|--------|----------|--------|------------|
| Generic | `from-gray-50 to-gray-100` | `border-gray-200` | gray |
| Primary action | `from-primary-50 to-primary-100` | `border-primary-200` | primary |
| Money in | `from-green-50 to-green-100` | `border-green-200` | green |
| Secondary | `from-purple-50 to-purple-100` | `border-purple-200` | purple |

### 6.3 Mobile menu icon colors

`text-blue-500`, `text-green-500`, `text-purple-500`, `text-emerald-500`, `text-sky-500`, `text-orange-500`, `text-violet-500`, `text-amber-500`, `text-red-500`, `text-cyan-500`

### 6.4 Buttons (common)

| Type | Classes |
|------|---------|
| Primary CTA | `bg-primary-600 hover:bg-primary-700 text-white rounded-lg shadow-sm` |
| Primary focus ring | `focus:ring-2 focus:ring-offset-2 focus:ring-primary-500` |
| Secondary / ghost | `border border-gray-200 hover:bg-gray-50` |

### 6.5 Cards (common)

| Type | Classes |
|------|---------|
| Standard card | `bg-white rounded-xl shadow-sm border border-gray-100 p-6` |
| Muted inset | `bg-gray-50 rounded-xl p-4 border border-gray-100` |

---

## 7. Shared components

| Component | File | Notes |
|-----------|------|-------|
| Modern shell | `layouts/dash2.blade.php` | Sidebar, header, mobile menu, bottom nav, footer |
| Legacy shell | `layouts/dash.blade.php` | Wraps sidebar + topmenu |
| Legacy sidebar | `user/sidebar.blade.php` | Left nav |
| Legacy top bar | `user/topmenu.blade.php` | `d-block d-md-none` mobile logo |
| Theme switch | `user/profile.blade.php` | `.theme-switch-track` |
| Page loader | `dash2` + `dashboard-base.css` | `.page-loading`, 80px spinner |

---

## 8. Zamlara mapping suggestions

| GrandBank token | Zamlara equivalent |
|-----------------|-------------------|
| `primary-500` `#0ea5e9` | Tailwind `primary` / CSS `--primary` |
| `secondary-500` `#14b8a6` | secondary accent |
| `bg-gray-50` page | portal layout background |
| `rounded-xl` cards | shadcn `Card` |
| `md:w-64` sidebar | `app-sidebar-layout` width token |
| `pb-16 md:pb-0` | `portal-mobile-nav` clearance |
| `max-w-8xl` | `PORTAL_MAX_WIDTHS` config |
| `grandbank_theme` dark | existing dark mode toggle |
| Menu tiles | extract `SelectableCard` / portal quick actions |
| Legacy `dash` pages | **Do not port** — rebuild on modern stack only |

---

## 9. Dependencies (modern stack)

```json
{
  "tailwindcss": "3.4.x",
  "alpinejs": "3.7.x",
  "lucide": "0.468.x",
  "laravel-mix": "6.x"
}
```

Icons: Lucide via `data-lucide` attributes, initialized in `dashboard.js`.
