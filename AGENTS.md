
## Portal UI

- Never hardcode values that already exist as data (tier names, prices, member fields, colors, spacing) — use props, shared Inertia data, theme tokens, or layout config.
- Never duplicate a UI pattern across files — extract shared components first (`resources/js/components/portal/`: `FormField`, `SelectableCard`, `PageHero`, `CalloutCard`, etc.). Check existing components and conventions before creating new ones.
- No page-level horizontal overflow on mobile: shell uses `min-w-0` / `overflow-x-clip`; wide tables scroll inside `PortalTable`; badges stay compact/truncated.
- Mobile bottom bar only on primary destinations (`config/portal-theme.php` → `mobile_nav.visible_on_components`). Hide on focused flows (receipt, payment, settings forms, profile). **Focused pages must pass `back` on `PortalLayout` / `PortalPageHeader`** (top-left + centered title) — never leave users with only browser-back.

## Communication

Keep every response short and direct — no long explanations, no restating what the user already knows, no "here's why" essays unless asked. Format: what you did, the code/diff, and one line only if something needs the user's decision.
