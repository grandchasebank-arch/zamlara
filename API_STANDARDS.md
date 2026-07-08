# API Standards — Zamlara

This document defines the **one JSON response format** for token-authenticated API routes and admin JSON endpoints.

**Structural reference:** `C:\xampp\htdocs\grandbank` — borrow its `Admin/` vs `User/` controller split and Sanctum/Fortify auth wiring only. **Do not** copy GrandBank's JSON shapes (mixed `status`/`success`/`code` fields, semantic errors returned with HTTP 200, etc.).

**Response reference:** original ZAM app — every JSON API endpoint uses the same two shapes below with real HTTP status codes.

---

## Scope: what uses this spec

| Layer | Response style | Auth |
|-------|----------------|------|
| **Inertia web portal** (`resources/js/pages`) | `Inertia::render()` — props, redirects, session flash | Breeze session (`web` guard) |
| **`routes/api.php`** | JSON envelope (this spec) | Sanctum token (`auth:sanctum`) — mobile / third-party clients |
| **Filament / admin JSON** | JSON envelope (this spec) | Per-route (`users.is_admin` or `members.role`) |

The Inertia portal does **not** use the `{ success, data }` envelope. Controllers behind `routes/web.php` return pages and shared props via `HandleInertiaRequests`; validation errors use Inertia's default redirect + `$errors` bag.

This spec applies only to `response()->json()` on `routes/api.php` and any Filament or admin endpoints that return JSON.

---

## 1. Response envelope

### Success

```json
{
  "success": true,
  "data": {}
}
```

- `data` — payload (object, array, or `null`)
- No other top-level keys on success

### Failure

```json
{
  "success": false,
  "error": "Human-readable message.",
  "code": "ERROR_CODE"
}
```

- `error` — short message for the client or UI
- `code` — stable machine-readable string (SCREAMING_SNAKE_CASE)
- `data` — optional; only used on **422** validation failures (see §3)

**Rules**

- Always set the correct **HTTP status code** on the response. Never encode success/failure only in the body.
- Never return HTML inside `data`.
- Never add duplicate status fields (`status`, `message`, `status_code`) to the JSON body.
- Never return HTTP 200 for an error.

---

## 2. HTTP status codes

| Situation | HTTP status | Example `code` |
|-----------|-------------|----------------|
| OK — read, update, list | **200** | — (success only) |
| Created | **201** | — (success only) |
| Bad request / malformed input | **400** | `BAD_REQUEST` |
| Not authenticated | **401** | `UNAUTHENTICATED` |
| Authenticated but not allowed | **403** | `FORBIDDEN` |
| Resource not found | **404** | `NOT_FOUND` |
| Validation failed | **422** | `VALIDATION_ERROR` |
| Server error | **500** | `SERVER_ERROR` |

Use **401** for missing/invalid auth. Use **403** when the user is logged in but lacks permission (e.g. no linked member, not portal admin).

---

## 3. Examples

### 200 OK — single resource

```json
{
  "success": true,
  "data": {
    "id": "019f3013-df83-7269-9cd0-708bfaffcedf",
    "name": "Jane Doe",
    "tier": "Explorer"
  }
}
```

### 200 OK — list

```json
{
  "success": true,
  "data": [
    { "name": "Explorer", "rank": 1, "price": "1500.00" }
  ]
}
```

### 201 Created

```json
{
  "success": true,
  "data": {
    "id": "019f3013-df83-7269-9cd0-708bfaffcedf",
    "status": "PENDING"
  }
}
```

HTTP status: **201**.

### 400 Bad Request

```json
{
  "success": false,
  "error": "Upgrade requests are currently disabled.",
  "code": "UPGRADE_DISABLED"
}
```

### 401 Unauthorized

```json
{
  "success": false,
  "error": "Unauthenticated.",
  "code": "UNAUTHENTICATED"
}
```

### 403 Forbidden

```json
{
  "success": false,
  "error": "You do not have permission to perform this action.",
  "code": "FORBIDDEN"
}
```

### 404 Not Found

```json
{
  "success": false,
  "error": "Upgrade request not found.",
  "code": "NOT_FOUND"
}
```

### 422 Unprocessable Entity

```json
{
  "success": false,
  "error": "The given data was invalid.",
  "code": "VALIDATION_ERROR",
  "data": {
    "fields": {
      "email": ["The email field is required."],
      "amount_claimed": ["The amount claimed must be greater than 0."]
    }
  }
}
```

HTTP status: **422**.

Field-level messages live under `data.fields` (field name → array of strings). Override `failedValidation()` on API Form Requests to throw `HttpResponseException` with this shape instead of Laravel's default redirect/JSON response.

### 500 Internal Server Error

```json
{
  "success": false,
  "error": "An unexpected error occurred.",
  "code": "SERVER_ERROR"
}
```

Do not leak exception details in production.

---

## 4. Pagination

Paginated lists still use the success envelope. Put items and pagination metadata inside `data`:

```json
{
  "success": true,
  "data": {
    "items": [],
    "pagination": {
      "current_page": 1,
      "per_page": 15,
      "total": 72,
      "last_page": 5
    }
  }
}
```

HTTP status: **200**. Default `per_page`: **15**; max **100**.

---

## 5. Error codes (conventions)

Define domain-specific codes as needed. Standard codes:

| `code` | When |
|--------|------|
| `UNAUTHENTICATED` | No valid session/token |
| `FORBIDDEN` | Auth OK, action denied |
| `NOT_FOUND` | Resource missing or not visible to caller |
| `VALIDATION_ERROR` | Form Request / input validation failed |
| `BAD_REQUEST` | Malformed or unacceptable request |
| `SERVER_ERROR` | Unhandled exception |

Domain examples: `UPGRADE_DISABLED`, `TIER_RANK_TOO_LOW`, `RECEIPT_ALREADY_REVIEWED`.

---

## 6. Folder structure (from GrandBank — structure only)

```
app/
  Http/
    Controllers/
      Auth/              # Login, register, token issuance (Breeze + Sanctum)
      User/              # Member-facing portal API (scoped to auth member)
      Admin/             # Portal admin API (members.role === 'admin')
    Middleware/          # EnsureHasMember, EnsureMemberIsAdmin
    Requests/            # Form requests per action (User/, Admin/ subfolders)
  Models/                # $fillable + casts(); HasUuids where applicable
  Services/              # Business logic — thin controllers
  Enums/                 # Backed enums for status/role/clearance
  Support/
    ApiResponse.php      # Envelope helper (to be implemented)
```

**Two admin layers — do not merge**

| Layer | Gate | Used for |
|-------|------|----------|
| Filament `/admin` | `users.is_admin` | CRUD resources, staff back office |
| `Admin/` API controllers | `members.role === 'admin'` | Upgrade review, overrides, `reviewed_by` / `set_by` FKs |

Controllers stay thin. Services own business rules. Policies own authorization.

---

## 7. Auth wiring (from GrandBank — structure only)

- **Fortify** (or Breeze) — web session login/register for Inertia portal
- **Sanctum** — `HasApiTokens` on `User`; `auth:sanctum` on API routes; token issuance after password login for SPA/API clients
- Register `routes/api.php` in `bootstrap/app.php`
- Portal API middleware stack: `auth:sanctum` → `member` → (`member.admin` for `Admin/` routes)

Filament's default UI is Livewire/HTML and does not use this envelope. Any Filament or admin action that returns `response()->json()` **must** follow this spec.

---

## 8. Implementation (when built)

`App\Support\ApiResponse` helper:

- `ApiResponse::success(mixed $data, int $status = 200)`
- `ApiResponse::created(mixed $data)`
- `ApiResponse::paginated(LengthAwarePaginator $paginator)`
- `ApiResponse::error(string $error, string $code, int $status, ?array $data = null)`

Base API Form Request — override `failedValidation()`:

```php
protected function failedValidation(Validator $validator): void
{
    throw new HttpResponseException(
        ApiResponse::error(
            error: 'The given data was invalid.',
            code: 'VALIDATION_ERROR',
            status: 422,
            data: ['fields' => $validator->errors()->toArray()],
        )
    );
}
```

Register exception rendering in `bootstrap/app.php` / `Handler` so API routes wrap unexpected errors in the failure envelope.

---

## 9. Anti-patterns (GrandBank — do not use)

- HTTP 200 with `"status": 419` or `"status": 201` in the body for errors
- Mixing `success` (string), `message`, and `code` as interchangeable keys
- Returning raw Eloquent models without the envelope
- Different JSON shapes per controller
