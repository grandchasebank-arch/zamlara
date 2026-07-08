# Zamlara — Production Deployment Checklist

Use before promoting to production. Check off each item; do not commit real secrets to the repo.

Legend: `[ ]` pending · `[x]` done

---

## Application URL

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_URL` set to the public HTTPS origin (e.g. `https://portal.example.com`)
- [ ] `APP_KEY` generated on the server (`php artisan key:generate`) and stored only in `.env`
- [ ] Trusted proxies / HTTPS termination configured if behind a load balancer or CDN

---

## Database

- [ ] `DB_CONNECTION` set to production driver (`mysql` / `pgsql` — not `sqlite`)
- [ ] `DB_HOST`, `DB_PORT`, `DB_DATABASE` set for the production instance
- [ ] `DB_USERNAME` and `DB_PASSWORD` set via host secrets manager (not in git)
- [ ] Database user has least-privilege grants (no superuser in app config)
- [ ] `php artisan migrate --force` run successfully on production
- [ ] Base seeders run if required (`TierSeeder`, `SettingsSeeder`, `FeatureFlagSeeder`, `BadgeSeeder`, `AdminSeeder`)

---

## Sanctum (API token auth)

- [ ] `SANCTUM_STATEFUL_DOMAINS` includes your production portal host(s) and any SPA subdomains (comma-separated, no scheme)
- [ ] Cookie/session domain settings align with the portal origin if using SPA + API on the same top-level domain
- [ ] `SANCTUM_TOKEN_PREFIX` set if you want prefixed tokens in logs (optional)

---

## Mail transport

- [ ] `MAIL_MAILER` set to a real driver (`smtp`, `ses`, `postmark`, etc. — not `log`)
- [ ] `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` configured for the provider
- [ ] `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` set to a verified sender domain
- [ ] Test message sent from production (password reset or admin alert)

---

## Queue worker

- [ ] `QUEUE_CONNECTION` set to `database` or `redis` (not `sync` in production)
- [ ] Queue worker process supervised (Supervisor, systemd, Horizon, or platform worker)
- [ ] Failed jobs table monitored (`php artisan queue:failed`)
- [ ] Worker restarted after each deploy

---

## Storage (payment receipts)

- [ ] `PAYMENT_RECEIPT_DISK` set (default `payment_receipts`)
- [ ] Production disk driver configured in `config/filesystems.php` (e.g. `s3` or private local path)
- [ ] `php artisan storage:link` run if serving public assets from `storage/app/public`
- [ ] Receipt disk is **private** — not web-accessible without signed URLs or admin review
- [ ] Backup / retention policy defined for receipt objects

---

## Runtime & caching

- [ ] `php artisan config:cache`, `route:cache`, and `view:cache` run after deploy
- [ ] Opcache enabled on PHP-FPM
- [ ] Scheduler cron entry: `* * * * * php /path/to/artisan schedule:run`

---

## Post-deploy smoke

- [ ] Staff can log into Filament `/admin` (`users.is_admin`)
- [ ] Member can register, log in, and reach `/dashboard`
- [ ] Portal pages load: profile, upgrades, receipts, notifications
- [ ] API health: `GET /up` returns OK
