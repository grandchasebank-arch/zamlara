# Task 7 — Final review Important fixes

**Date:** 2026-07-18  
**Branch:** `feat/member-profile-names-location`  
**Status:** Complete

## What changed

1. **PortalFlowTest false-pass** — `tests/Feature/Portal/PortalFlowTest.php` now PATCHes `/profile` with `first_name`, `last_name`, `title`, `location` (no `avatar_url` / legacy `name`). Asserts DB has expected `first_name` / `last_name` / `name` / `location` after the redirect so a validation failure cannot false-pass.
2. **Name → first/last backfill** — `Member` saving hook: when `first_name` is blank and `name` is filled, split via `MemberName::split` (empty first → `'Member'`), then sync `name = MemberName::join(first, last)` as before when first/last dirty or name blank.

## Files

| File | Change |
|------|--------|
| `app/Models/Member.php` | Backfill first/last from `name` on save |
| `tests/Feature/Portal/PortalFlowTest.php` | Modern profile fields + DB assert |

## Tests

```
php artisan test --filter="PortalFlowTest|MemberNameSyncTest|ProfilePageTest|MemberProfileApiTest|RegistrationTest"
→ 12 passed (110 assertions)

php artisan test --filter=PortalFlowTest
→ 1 passed (71 assertions)

php artisan test
→ 173 passed (742 assertions)
```

## Concerns

None for these fixes. Backfill only runs when `first_name` is blank; first/last remain source of truth when present.
