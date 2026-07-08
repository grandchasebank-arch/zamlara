# Zamlara — Agent Instructions

Read these before any work:

- [MIGRATION_NOTES.md](MIGRATION_NOTES.md) — Postgres→MySQL/Laravel schema decisions and porting notes
- [API_STANDARDS.md](API_STANDARDS.md) — JSON envelope for `routes/api.php` only; Inertia portal uses `Inertia::render()`
- [PROGRESS_CHECKLIST.md](PROGRESS_CHECKLIST.md) — Ordered build plan; check off items as they are completed
- [UI_FIX_CHECKLIST.md](UI_FIX_CHECKLIST.md) — Portal UI: replace custom components with shadcn/ui

## Delegation — Copilot CLI

When a task is purely mechanical and repetitive — boilerplate test files, fixing linter/formatting errors, or generating near-identical CRUD files once a pattern is established — delegate that specific task to Copilot CLI instead of doing it yourself.

**Never delegate:**

- Architecture decisions
- Schema changes
- Anything touching `MIGRATION_NOTES.md` or `API_STANDARDS.md` rules

**Coordination:**

- Run one agent at a time; never have both editing simultaneously
- Update `PROGRESS_CHECKLIST.md` yourself after Copilot CLI's output is reviewed and accepted

## Portal UI

- Never hardcode values that already exist as data (tier names, prices, member fields, colors, spacing) — use props, shared Inertia data, theme tokens, or layout config.
- Never duplicate a UI pattern across files — extract shared components first (`resources/js/components/portal/`: `FormField`, `SelectableCard`, `PageHero`, `CalloutCard`, etc.). Check existing components and conventions before creating new ones.

## Communication

Keep every response short and direct — no long explanations, no restating what the user already knows, no "here's why" essays unless asked. Format: what you did, the code/diff, and one line only if something needs the user's decision.
