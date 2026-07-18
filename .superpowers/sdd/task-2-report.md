# Task 2 Report: Migration, model sync, factory

**Status:** DONE  
**Branch:** feat/member-profile-names-location  
**Date:** 2026-07-18

## Summary

Added `members.first_name` / `members.last_name` via migration with backfill from `name` using `MemberName::split` / `join`. Synced `name` from first/last on `Member` save. Exposed both fields in `toApiArray()`. Updated `MemberFactory` (definition + `forUser()`).

## TDD cycle

### RED

1. Created `tests/Feature/MemberNameSyncTest.php` verbatim from the brief.
2. Ran `php artisan test --filter=MemberNameSyncTest`.
3. Result: **FAIL** — `table members has no column named first_name` (2 tests, 0 assertions). Expected failure confirmed.

### GREEN

1. Created migration `2026_07_18_083000_add_first_last_name_to_members_table.php` (backfill via `MemberName`; skipped `->change()` — see Concerns).
2. Updated `app/Models/Member.php`: fillable, saving sync, `toApiArray()`.
3. Updated `database/factories/MemberFactory.php`: first/last in definition + `forUser()`.
4. Ran `php artisan migrate` then `php artisan test --filter=MemberNameSyncTest`.
5. Result: **PASS** — 2 tests, 4 assertions, 1.09s.

## Files

| File | Action |
|------|--------|
| `database/migrations/2026_07_18_083000_add_first_last_name_to_members_table.php` | Create — columns + backfill |
| `app/Models/Member.php` | Modify — fillable, saving sync, API payload |
| `database/factories/MemberFactory.php` | Modify — first/last generation |
| `tests/Feature/MemberNameSyncTest.php` | Create — sync + API coverage |

## Commit

```
51980c2 feat: add member first_name and last_name with name sync
```

Only the four task files were staged; unrelated WIP left unstaged.

## Self-review

- **Scope:** No Filament forms, portal UI, or `users.name` changes.
- **TDD:** Test first; RED verified; GREEN confirmed.
- **Spec alignment:**
  - Migration adds nullable `first_name`/`last_name`, backfills from `name`, empty first → `'Member'`.
  - Saving dirty first/last (or blank name) joins into `name`.
  - Existing tier/`display_level` saving logic preserved in same callback.
  - `toApiArray()` includes `first_name`, `last_name`, `name`.
  - Factory sets first/last/name; `forUser()` splits `User::name`.
- **Concerns:** `doctrine/dbal` is not installed, so `first_name` was left nullable in DB (brief fallback). Forms/models should enforce required later (Task 3+).

## Next task

Task 3+ will wire Filament/portal forms to first_name/last_name and validate required first name.
