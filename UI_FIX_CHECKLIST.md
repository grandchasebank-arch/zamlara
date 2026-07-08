# UI Fixes — Replace Custom Components with shadcn/ui

## Process rules

- Work through the sections below **one at a time, in order**.
- After finishing a section, **test it** (run the app/build, click through the affected page(s), confirm no regressions) and **get explicit confirmation** before starting the next section.
- Do not batch multiple sections into one commit/PR — one section = one verified, confirmed change.
- If a section fails testing, fix it in place before moving on; do not proceed with an unresolved item.

# UI Fixes — Replace Custom Components with shadcn/ui

Goal: stop hand-building UI (forms, profile cards, status pills) and standardize on shadcn/ui's ready-made, registry-installed components. Every item below names the custom code to remove and the shadcn component/pattern to install instead.

**Priority order:** 1 (Form) → 3 (Badge) → 2 (Profile) → 5 (welcome.tsx) → 6 (cleanup)

---

## 1. Forms → shadcn `Form` (react-hook-form + zod)

**Problem:** `pages/portal/receipts.tsx` and `pages/portal/upgrades.tsx` hand-roll forms with `useForm` (Inertia) + manual `<Label>` + `<Input>` + `<InputError>` blocks, duplicated across both files. A `components/portal/form-field.tsx` wrapper was built to DRY this up but is never imported anywhere.

**Fix:**

- [x] Run `npx shadcn@latest add form` to install the official `Form`, `FormField`, `FormItem`, `FormLabel`, `FormControl`, `FormMessage` components (built on react-hook-form + zod resolver).
- [~] Delete `resources/js/components/portal/form-field.tsx` — **kept**; still used by `pages/portal/profile.tsx` (pending Form migration in a later pass).
- [x] Rebuild the receipts upload form and the upgrade-request form using the installed `Form` component + a zod schema per form.
- [x] Keep Inertia's `router.post()` only for the network submit call; let shadcn `Form` own field state/validation.

## 2. Profile / member info → shadcn `Card` + `Avatar`

**Problem:** Member/profile display (dashboard "Membership" card, `pages/settings/profile.tsx`) is built from scratch per page instead of a single reusable pattern.

**Fix:**

- [ ] Run `npx shadcn@latest add avatar card badge separator` (avatar not yet installed).
- [ ] Build one `ProfileCard` block using only installed shadcn primitives: `Card` + `CardHeader` + `Avatar` + `Badge` + `Separator`.
- [ ] Reuse that one block on `pages/settings/profile.tsx` and the dashboard membership card.

## 3. Status pills → shadcn `Badge` variants, not a custom component

**Problem:** `components/portal/status-badge.tsx` hardcodes raw Tailwind colors (`bg-green-100`, `bg-yellow-100`, `bg-red-100`) instead of shadcn's `Badge` variant system and the app's theme tokens.

**Fix:**

- [ ] Run `npx shadcn@latest add badge` if not already the standard CVA-variant version.
- [ ] Extend `badgeVariants` in `components/ui/badge.tsx` with `success` / `warning` variants using theme tokens (add `--color-success` / `--color-warning` to `app.css` `@theme`).
- [ ] Keep only `formatPortalStatus()` (real logic) — drop the custom color-map component for `<Badge variant={...}>`.

## 4. Tables → already correct, keep as-is

`components/portal/portal-table-card.tsx` wraps shadcn `Table` primitives rather than replacing them — right pattern, no change needed.

## 5. Landing page → rebuild on shadcn

**Problem:** `pages/welcome.tsx` is the untouched Laravel starter boilerplate — 790 lines, ~148 hardcoded hex colors, no shadcn components.

**Fix:**

- [ ] Rebuild using `Card`, `Button`, and theme tokens (`bg-background`, `text-foreground`), or remove if unused.

## 6. Housekeeping

- [ ] Normalize line endings in `pages/portal/receipts.tsx` (200+ corrupted `\r\r\n`) — run `npm run format`.
- [ ] Before building any future primitive, check `components/ui/` first per `.cursor/rules/portal-ui.mdc`.

## 7. Navigation & layout polish (FAB / mobile tabs / tables)

- [x] Remove floating **Upgrade** FAB (`app-sidebar-layout.tsx`); place Upgrade CTA in the top header (desktop).
- [x] Add mobile bottom tab bar (`portal-mobile-nav.tsx`, `md:hidden`) + `pb-16` content padding so fields aren’t covered.
- [x] Tighten portal/notifications table cell padding + `whitespace-nowrap` / `min-w` to stop awkward wraps.
