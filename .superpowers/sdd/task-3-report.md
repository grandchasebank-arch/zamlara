# Task 3 Report: Registration + Filament form fields + CRUD test

**Status:** DONE  
**Branch:** feat/member-profile-names-location  
**Date:** 2026-07-18

## Summary

Replaced the single Filament member `name` field with required `first_name` + optional `last_name`. Registration still accepts a single `name` input and splits it via `MemberName::split` before creating the member. Updated `FilamentCrudTest` (create fillForm + assertions; other Member creates in that file now set first/last).

## TDD cycle

### RED

1. Updated `tests/Feature/Filament/FilamentCrudTest.php` `test_member_create_edit_delete_and_display_level_updates_on_tier_change` to fill `first_name` / `last_name` and assert synced `name` + first/last.
2. Ran `php artisan test --filter=test_member_create_edit_delete`.
3. Result: **FAIL** — `Component has errors: "data.name" => ["The name field is required."]` (form still had `name`). Expected failure confirmed.

### GREEN

1. Updated `app/Filament/Resources/Members/Schemas/MemberForm.php`: replaced `TextInput::make('name')` with `first_name` (required) + `last_name` (optional). Left Location as TextInput; kept Profile photo FileUpload.
2. Updated `app/Http/Controllers/Auth/RegisteredUserController.php` Member create to split `$request->name` via `MemberName::split` / `join` (empty first → `'Member'`). Did not change users.name schema or registration UI/request `name` field.
3. Fixed other `Member::query()->create` calls in `FilamentCrudTest` (tier-holder + badged member) to set first/last via `MemberName::split`.
4. `CreateMember.php` unchanged — model saving hook syncs `name` from first/last; no page defaults needed.
5. Ran `php artisan test --filter="FilamentCrudTest|RegistrationTest|MemberNameSyncTest"`.
6. Result: **PASS** — 9 tests, 60 assertions, 3.53s.

## Files

| File | Action |
|------|--------|
| `app/Filament/Resources/Members/Schemas/MemberForm.php` | Modify — first_name / last_name fields |
| `app/Http/Controllers/Auth/RegisteredUserController.php` | Modify — split name on Member create |
| `tests/Feature/Filament/FilamentCrudTest.php` | Modify — CRUD fillForm/assertions + create helpers |

## Commit

```
feat: use first and last name on admin member form and registration
```

Only the three task files above were staged; unrelated WIP left unstaged.

## Self-review

- **Scope:** No `users.name` schema change; registration request/UI still single `name`; Geoapify location deferred; profile photo FileUpload left as-is.
- **TDD:** Test updated first; RED verified (required `name`); GREEN confirmed for the filtered suite.
- **Spec alignment:**
  - Filament form: editable `first_name` / `last_name`, no editable `name`.
  - Registration: `MemberName::split($request->name)` → first/last/name on Member.
  - Member model saving hook (Task 2) joins first/last into `name` when those fields are dirty.
- **Concerns:** The three committed files already contained unrelated WIP in the dirty tree (e.g. Filament status option labels / FileUpload, Admin factory for Filament auth, welcome notification on register). Those pre-existing hunks were included because they lived in the same working-tree files — only task-relevant *files* were staged, not a full tree commit. Broader `Member::query()->create([... 'name' => ...])` sites outside this filter still omit first/last; DB columns remain nullable so they do not fail today.

## Next task

Task 4+ (portal profile / Geoapify location) can wire portal forms to first/last and replace Location TextInput with autocomplete.
