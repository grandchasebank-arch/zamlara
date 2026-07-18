# Member profile: first/last name, Geoapify location, avatar upload

**Date:** 2026-07-18  
**Status:** Approved for planning  
**Approach:** Shared portal component + keep `name` synced

## Goal

Improve member profile editing in Filament admin and the portal so that:

1. Name is collected as **first name** and **last name** (DB updated).
2. Location/address gets **Geoapify** autocomplete while typing.
3. Portal profile supports **click-to-upload** profile photo (no Avatar URL field).

## Non-goals

- Splitting `users.name` / auth registration into first/last (deferred).
- Assigned-to / staff assignment fields.
- Proxying Geoapify through Laravel (key is public Vite env for autocomplete).
- Structured address components (city, postcode columns) — store a single formatted string in `location`.

## Data model

### Migration (`members`)

- Add `first_name` (string, required after backfill).
- Add `last_name` (string, nullable — single-word names may have empty last name).
- Keep existing `name` column as the synced full-name display/search field.
- Keep `location` (nullable string) and `avatar_url` (nullable string).

### Backfill

For each existing `members.name`:

- First whitespace-separated token → `first_name`.
- Remainder (trimmed) → `last_name` (empty string if none).
- Recompute `name = trim(first_name + ' ' + last_name)` so it stays consistent.

### Sync rule

Whenever `first_name` or `last_name` changes (model saving hook or explicit form mutator):

```text
name = trim(first_name + ' ' + last_name)
```

Do not accept independent edits to `name` in admin/portal forms; UI edits first/last only.

### API / Inertia

Continue exposing `name` for display and search. Also expose `first_name` and `last_name` on member profile payloads so the portal form can bind correctly.

`users.name` remains a single field for auth. This change does **not** update `users.name` when member first/last change.

## Location autocomplete

### Provider

- Library: `@geoapify/geocoder-autocomplete`
- API key via env (never hardcoded in source):

```env
GEOAPIFY_API_KEY=
VITE_GEOAPIFY_API_KEY="${GEOAPIFY_API_KEY}"
```

Document placeholders in `.env.example`. Real key lives only in local/production `.env`.

### Shared React component

- Path: `resources/js/components/portal/address-autocomplete.tsx` (or equivalent under `components/portal/`).
- Props: `value`, `onChange`, `id`, `disabled`, error wiring compatible with existing `FormField`.
- Behavior:
  - Mount Geoapify autocomplete on a container.
  - On place select → set `location` to the formatted address string.
  - Free-text entry remains valid if the user does not pick a suggestion.
  - If `VITE_GEOAPIFY_API_KEY` is missing → render a plain text input (no crash).

### Surfaces

| Surface | Behavior |
|---------|----------|
| Portal `/profile` | Use shared `AddressAutocomplete` for Location |
| Filament Member form | Geoapify on Location field (same key via config / Filament asset or Alpine mount of the library) |

## Portal profile UI

Replace current editable fields:

| Before | After |
|--------|--------|
| Name | First name + Last name (half width each) |
| Title | Title (unchanged) |
| Location | Geoapify autocomplete |
| Avatar URL | Removed |

### Avatar upload

- Click avatar (and/or “Change photo” control) opens file picker.
- Accept jpeg/png/webp, max 5 MB.
- Preview locally before save.
- On save: store on `public` disk under `avatars/`, persist public URL in `avatar_url`.
- Use multipart form (`forceFormData`) with Inertia `patch`/`post` as required by the upload.

Summary card continues to show avatar from `avatar_url`.

## Filament admin Member form

- Replace single `name` TextInput with `first_name` + `last_name`.
- Sync `name` on create/save (page mutators and/or model hook).
- Location: Geoapify autocomplete helper text “Start typing an address”.
- Profile photo: keep existing `FileUpload` on `avatar_url` (`public` / `avatars/`).
- Tables/search may keep searching on synced `name`.

## Registration / create paths

- Portal registration and factories that set `name` must also set `first_name` / `last_name` (split helper) so new rows stay consistent.
- Filament Create Member uses first/last fields; `name` derived.

## Error handling

- Missing Geoapify key → plain text location input.
- Validation failures (names, image type/size) → field errors (Inertia) or Filament notifications.
- Upload failure → do not wipe existing `avatar_url`.

## Testing

- Migration backfill + name sync (unit or feature).
- Portal profile update with `first_name`, `last_name`, `location`.
- Portal avatar file upload stores and updates `avatar_url`.
- Filament member create/edit with first/last still passes CRUD coverage.
- Update `ProfilePageTest` and factories accordingly.

## Out of scope follow-ups

- Structured address columns.
- Auth registration first/last UI.
- Login activity / Assigned to (separate work).
