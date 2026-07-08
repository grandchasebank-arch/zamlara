# Postgres → MySQL / Laravel 12 Migration Notes

## Dropped entirely (not needed in Laravel)

| Postgres item | Why it's gone |
|---|---|
| `knex_migrations`, `knex_migrations_lock` | Knex's own migration-tracking tables. Laravel tracks migrations in its own `migrations` table, created automatically the first time you run `php artisan migrate`. |
| RLS policies (`rls_policies.sql`) | Postgres row-level security has no MySQL equivalent and isn't needed — Laravel enforces authorization in middleware/policies (`requireAuth`, `requireAdmin`, model scoping by `member_id`), same as your Hono backend already does by bypassing RLS with the service-role key. |
| `get_my_member_id()` function | Was RLS plumbing (`auth.uid()` → member row). Laravel resolves the authenticated member directly from the request/guard — no DB function needed. |
| `gen_random_uuid()` / pgcrypto | MySQL has no native UUID generator used as a column default in a portable way. Replaced by generating UUIDs in the application layer — add the `Illuminate\Database\Eloquent\Concerns\HasUuids` trait to each model with a `uuid` PK; Laravel fills `id` before insert. |
| `CHECK` constraints | MySQL 8 technically supports `CHECK`, but Laravel's schema builder has no first-class helper for it and it's easy to bypass via raw queries/seeders. Converted to either: **enum columns** (`file_type`, `payment_receipts.status`, `feature_flags.category`) or **Form Request validation** (`amount_claimed > 0`, `settings.id = 1` singleton pattern). See table below. |
| `timestamp with time zone` | MySQL has no tz-aware timestamp type. Using plain `timestamp`/`datetime` and storing everything in UTC (set `'timezone' => 'UTC'` in `config/app.php`, which is Laravel's default). |
| `jsonb` | Converted to MySQL `json`. Functionally similar for your use case (`tiers.benefits` is just read/written as a whole array, not queried by key), so no behavior change expected. |

## Table-by-table conversion notes

- **`tiers`** — `benefits jsonb DEFAULT '[]'` → `json` column, nullable, with the `'[]'` default applied at the **model** level (`protected $attributes = ['benefits' => '[]'];` or a mutator), not the DB, since MySQL JSON column defaults need a wrapped expression and it's simpler to keep it in PHP.
- **`badges`**, **`members`**, **`upgrade_requests`** — foreign keys to `tiers.name` (not `tiers.id`) are preserved as-is to match your existing backend logic verbatim (tier comparisons, `rank` checks, etc. all key off the name string). If you want to normalize to `tier_id` FKs later, that's a clean follow-up migration, not a blocker now.
- **`sessions_custom`** — **removed.** The legacy custom session-token table was never wired in application code. Auth uses **Laravel session cookies** for the Inertia portal (`routes/web.php`) and **Sanctum personal access tokens** for `routes/api.php`. Migration `2026_07_05_000015_drop_sessions_custom_table` drops the table; the original create migration is a no-op.
- **`notifications`** → renamed to **`app_notifications`**. Laravel's own notification system (`php artisan notifications:table`) expects a table literally called `notifications` with polymorphic `notifiable_type`/`notifiable_id` columns. Since your notifications are member-only, a separate table avoids the clash and keeps a straight `member_id` FK.
- **`payment_receipts.file_type`** — `CHECK (IN ('pdf','image'))` → `enum('pdf','image')`.
- **`payment_receipts.status`** — `CHECK (IN ('PENDING_REVIEW','ACCEPTED','REJECTED'))` → `enum(...)`.
- **`payment_receipts.amount_claimed > 0`** — enforce in the store/update Form Request (`'amount_claimed' => 'required|numeric|gt:0'`), not at the DB layer.
- **`feature_flags.category`** — `CHECK (IN ('PAYMENT','DASHBOARD','ADMIN'))` → `enum(...)`.
- **`settings`** — `CHECK (id = 1)` singleton pattern → plain `unsignedTinyInteger` primary key with no enforcement at the DB layer; enforce it in a `Settings::current()` model accessor that always does `firstOrCreate(['id' => 1])`, and never expose `id` as fillable.
- **`upgrade_requests.updated_at`**, **`members.updated_at`**, **`settings.updated_at`**, **`feature_flags.updated_at`** — the Postgres `set_updated_at()` trigger is replaced by MySQL's native `ON UPDATE CURRENT_TIMESTAMP` (`->useCurrentOnUpdate()` in the migration). No app code needed — this also happens to be exactly what Eloquent's automatic timestamps do anyway.

## Still needs porting (not schema — application logic)

These were DB triggers/functions in Postgres; there's no MySQL migration file for them because they belong in Eloquent model events/observers instead:

- `sync_payment_receipt_member_id()` → `PaymentReceipt::creating()` — copy `member_id` from the parent `UpgradeRequest`.
- `sync_member_display_level()` → `Member::saving()` — when `tier` changes, look up `tiers.label` and set `display_level`.

## UUID primary keys — model setup reminder

Every table above uses a `uuid` primary key with no DB-side default. Each corresponding Eloquent model needs:

```php
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Member extends Model
{
    use HasUuids;
    // ...
}
```

This generates the UUID in PHP right before insert — equivalent to what `gen_random_uuid()` did in Postgres.

## Running order

The migration filenames are already timestamp-ordered to satisfy FK dependencies:

```
tiers → badges → members → otp_codes → app_notifications
→ upgrade_requests → payment_receipts → settings → feature_flags
→ member_feature_overrides → profit_distributions → tier_change_history
→ event_bookings
```

Run with:
```
php artisan migrate
```

## Open question for you

You mentioned you haven't picked a production DB yet. If you end up **staying on Postgres** instead of MySQL, most of the enum/JSON/trigger conversions above become unnecessary — happy to generate a second, Postgres-native version of these same migrations (which would let you keep `jsonb`, real `CHECK` constraints, and `timestamptz`) if that's still on the table.
