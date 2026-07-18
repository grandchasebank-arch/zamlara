# Task 4 Report: Portal profile first/last + avatar upload (backend + tests)

**Status:** DONE  
**Branch:** feat/member-profile-names-location  
**Date:** 2026-07-18  
**Commit:** `d5ad249` — `feat: portal profile first/last name and avatar upload`

## Summary

Portal profile PATCH now accepts `first_name` / `last_name` (plus title/location) and optional `avatar` image upload. Avatar is stored on the `public` disk under `avatars/` and `avatar_url` is set to the public URL. Portal no longer accepts `avatar_url` URL edits. API `UpdateMemberProfileRequest` switched to first/last (still allows `avatar_url` for non-portal clients). Route remains PATCH-only.

## TDD cycle

### RED

1. Rewrote `tests/Feature/Portal/ProfilePageTest.php`:
   - `test_member_can_update_profile` sends `first_name` / `last_name` and asserts synced `name`.
   - Added `test_member_can_upload_avatar` with `Storage::fake('public')` and `UploadedFile::fake()->image(...)`.
   - `createPortalUser` sets `first_name` / `last_name` via `MemberName::split($user->name)`.
2. Ran `php artisan test --filter=ProfilePageTest`.
3. Result: **FAIL** — `The name field is required.` (redirect to `/` instead of `/profile`). Expected validation failure confirmed.

### GREEN

1. Updated `app/Http/Requests/Portal/UpdateProfileRequest.php` rules: `first_name` (required), `last_name` (nullable), `title`, `location`, `avatar` (image, jpeg/jpg/png/webp, max 5120).
2. Updated `app/Http/Controllers/Portal/ProfileController.php`: `abort_unless($member, 403)`; fill only first/last/title/location; if avatar file present, `store('avatars', 'public')` and set `avatar_url` from `Storage::disk('public')->url($path)`.
3. Updated `app/Http/Requests/User/UpdateMemberProfileRequest.php`: `first_name` / `last_name` with `sometimes`; kept `avatar_url` for API clients.
4. Ran `php artisan test --filter=ProfilePageTest`.
5. Result: **PASS** — 3 tests, 19 assertions, 5.06s.

## Files

| File | Action |
|------|--------|
| `app/Http/Requests/Portal/UpdateProfileRequest.php` | Modify — first/last + avatar file rules |
| `app/Http/Requests/User/UpdateMemberProfileRequest.php` | Modify — API first/last rules |
| `app/Http/Controllers/Portal/ProfileController.php` | Modify — avatar store + first/last fill |
| `tests/Feature/Portal/ProfilePageTest.php` | Modify — update + avatar upload tests |

## Commit

```
feat: portal profile first/last name and avatar upload
```

Only the four task files above were staged; unrelated WIP left unstaged. Did not change `routes/web.php` (PATCH retained). Did not modify `resources/js/types/index.ts` or portal React UI (Task 6).

## Self-review

- **Scope:** Backend + tests only; no React profile form changes; no route method change.
- **TDD:** Tests rewritten first; RED verified (`name` required); GREEN confirmed for `ProfilePageTest`.
- **Spec alignment:**
  - Portal PATCH: `first_name`, `last_name`, `title`, `location`, optional `avatar` file.
  - Rejects portal `avatar_url` URL edits (field removed from portal request rules).
  - Avatar on `public` disk `avatars/`; `avatar_url` = public URL.
  - API still accepts `avatar_url` URL for non-portal clients.
  - Model saving hook (Task 2) syncs `name` from first/last on save.
- **Concerns:** Portal React UI still posts `name` / `avatar_url` until Task 6 — profile updates from the live form will fail validation until the frontend is updated. Old avatar files are not deleted on replace.

## Next task

Task 5/6: portal profile UI (first/last fields + avatar upload control) and/or Geoapify location autocomplete.
