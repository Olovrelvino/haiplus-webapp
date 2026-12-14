# HAI+ Production Deployment — Hostinger VPS

Status at time of writing: **READY TO DEPLOY**, pending the ops pre-flight checklist in
section 4. Baseline: branch `main` at commit `d52e975`, tagged `v1.0.0` (rollback checkpoint).
Test results below are carried over from the production-readiness check already run against
this exact commit — regression (270/270), disposable MySQL suite (56/56), FE unit tests
(44/44), and `vite build` all passed. Not re-run here because nothing in this document changes
application code.

## 1. Stack, as the repo actually requires it

- **PHP** `^8.3` (Laravel 13). Required extensions beyond a standard PHP-FPM build:
  `pdo_mysql`, `mbstring`, `ctype`, `fileinfo`, `openssl`, `tokenizer`, `xml`, `curl`,
  `bcmath`, `intl`.
  **`gd` with WebP support is required** — `app/Support/RewardImage.php` and
  `app/Support/PrivateMedia.php` call `imagewebp()`/`imagecreatefromjpeg()`/
  `imagecreatefrompng()` directly and `abort(503)` if GD or WebP support is missing. This
  only matters once Rewards & Vouchers is turned on (see section 5) or for progress-photo
  uploads, which are live today — confirm this with Hostinger's panel/support before go-live;
  it cannot be checked from here without SSH.
- **MySQL** (not SQLite — SQLite is only the local/testing default in `.env.example`).
  The app's own disposable-MySQL test harness targets MySQL specifically, and the
  `sessions`/`cache`/`jobs` tables created by the stock Laravel migrations assume a real
  RDBMS for the `database` session/cache/queue drivers used below.
- **Node.js 20+** only needed to run `npm run build` (Vite 8). `public/build/` is
  git-ignored, so built frontend assets must be produced on deploy, not committed.
- **Web server**: Nginx + PHP-FPM, document root `public/`, standard Laravel rewrite rules.
- No queue package beyond Laravel's own `database` driver, no Redis/S3 package installed —
  the `.env.example` `AWS_*`/`REDIS_*` placeholders are unused skeleton defaults, not a
  requirement.

## 2. Environment variables (`.env` on the server — never committed)

| Variable | `.env.example` default | Required production value |
|---|---|---|
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | **`false`** — never `true` in production (stack traces leak internals) |
| `APP_URL` | `http://localhost:8000` | the real `https://` domain |
| `APP_KEY` | empty | generate on the server: `php artisan key:generate` (never reuse a dev key) |
| `LOG_LEVEL` | `debug` | `error` or `warning` |
| `DB_CONNECTION` | `sqlite` | `mysql` |
| `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | commented out | the real MySQL credentials, created fresh for this app (not reused from another site) |
| `SESSION_DRIVER` | `database` | keep `database`; add `SESSION_SECURE_COOKIE=true` (it already defaults to `true` whenever `APP_ENV=production`, per `config/session.php:172`, but set it explicitly) |
| `SESSION_DOMAIN` | `null` | the real domain (e.g. `.haiplus.id`) if subdomains need the same session, otherwise leave `null` |
| `QUEUE_CONNECTION` | `database` | see section 6 |
| `CACHE_STORE` | `database` | keep as-is; fine for this traffic scale |
| `MAIL_MAILER` | `log` | `smtp` (see section 3) |
| `HAI_PHASE2_PIC_APPROVED` | `false` | **keep `false`** |
| `HAI_PHASE2_REWARDS_ENABLED` | `false` | **keep `false`** |
| `HAI_PHASE2_REDEMPTIONS_ENABLED` | `false` | **keep `false`** |
| `HAI_PHASE2_VOUCHERS_ENABLED` | `false` | **keep `false`** |
| `HAI_PHASE2_REFERRALS_ENABLED` | `false` | keep `false` unless referrals are explicitly part of this release |
| every `HAI_*` program/registration/leaderboard var | empty | fill in from the real program configuration before launch — several controllers read these directly and have no other default |

`.env.example` itself is already committed with safe, secret-free placeholders (verified: no
real key, password, or token anywhere in it or in Git history). The server's actual `.env`
stays out of Git, as it always has.

## 3. HTTPS and SMTP

- **HTTPS**: the app has no code-level scheme enforcement (no `URL::forceScheme`, no
  `TrustProxies` override) — it relies entirely on the web server. On the Nginx vhost:
  terminate TLS (Hostinger's panel issues a free Let's Encrypt cert per domain), redirect
  port 80 → 443, and set `fastcgi_param HTTPS on;` in the HTTPS server block so
  `Request::isSecure()` resolves correctly (this is what makes `SESSION_SECURE_COOKIE`
  actually take effect).
- **SMTP**: set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`,
  `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`. `app/Notifications/ResetPasswordNotification.php`
  implements `ShouldQueue`, so it is only actually sent once a queue worker (or `sync`,
  section 6) processes it — with `log` or no worker, a self-service reset request silently
  never arrives, with no visible error to the admin or the member. The self-service
  forgot/reset-password routes exist in the API but are not linked from the login screen;
  the active path today is the admin-initiated reset in KOL Management. SMTP should still be
  configured correctly in case that routed-but-unlinked flow is reached directly.

## 4. Pre-flight checklist (do this on the VPS; not performed from here — no SSH was used)

1. Provision MySQL database + dedicated user/password for this app only.
2. Copy `.env.example` → `.env`, fill in every value from section 2, confirm the four
   `HAI_PHASE2_*_ENABLED` flags are `false`.
3. `composer install --no-dev --optimize-autoloader`
4. `php artisan key:generate`
5. `php artisan migrate --force` — **additive only**, nothing in this release drops a column
   or table (confirmed by reading every migration shipped since the last production tag; see
   section 5 on the two new ones). Take the backup in section 7 immediately before this step
   regardless.
6. `php artisan storage:link` — required for `Storage::disk('public')` (reward/voucher
   images) to be reachable as `/storage/...`.
7. `chown`/`chmod` so the PHP-FPM user can write to `storage/` and `bootstrap/cache/`
   (standard Laravel requirement; this repo adds nothing unusual here).
8. `npm ci && npm run build` (or build in CI and upload just `public/build/` — either way,
   `public/build/` must exist on the server; it is git-ignored, not shipped by `git pull`).
9. Confirm GD + WebP support (`php -m | grep -i gd`, then `php -r "var_dump(function_exists('imagewebp'));"`).
10. Add to crontab: `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1` —
    **required**. `routes/console.php` schedules `hai:phase2-tick` (every 15 min) and
    `hai:maintenance` (every minute, handles data-retention/erasure); neither runs at all
    without this cron entry.
11. Decide and set up the queue (section 6).
12. Smoke test: load the site over HTTPS, log in as an existing admin, confirm
    `/admin/dashboard` and `/admin/rewards` (Coming Soon card, not an error) render.

## 5. Migrations in this release (both additive, neither destructive)

- `2026_12_15_000001_add_reward_image_and_content_fields.php` — adds nullable `image_path`,
  `image_url`, `info`, `how_to_use`, `terms` columns to `rewards`.
- `2026_12_16_000001_add_force_password_change_to_users.php` — adds a `boolean` column to
  `users`, defaulted so existing rows are unaffected.

No column is dropped, no table is dropped, no data-destructive statement appears in either
file. No seeder runs automatically in production: `RewardsDemoSeeder` is guarded by
`app()->environment('local')` and is never called from `DatabaseSeeder` — `php artisan
db:seed` on the server will not create any dummy reward/voucher/catalog data.

## 6. Queue worker

`ResetPasswordNotification` is the only `ShouldQueue` job in the app. Two valid options,
pick one and record the choice in the server's deployment notes:

- **Simplest for this traffic level**: set `QUEUE_CONNECTION=sync` in `.env`. The one queued
  notification then sends inline on request, with no worker process to supervise. Recommended
  for the MVP unless another async job is added later.
- **If `database` is kept**: a long-running `php artisan queue:work --tries=3` process is
  required (via `supervisor` or a `systemd` unit), or queued jobs accumulate in the `jobs`
  table and never execute. Do not rely on `php artisan queue:work` run manually once — it
  must restart on crash and on deploy.

## 7. Backup procedure (before every deploy and on a schedule)

- **Database**: `mysqldump --single-transaction -u <user> -p <db> | gzip > backup-$(date +%Y%m%d%H%M).sql.gz`,
  stored outside the web root. `*.sql.gz`/`/backups/` are already git-ignored, so a dump
  never accidentally lands in the repo.
- **Storage**: back up `storage/app/public` (uploaded reward/voucher images and any
  progress photos) alongside the database dump — they are not in Git and not reproducible
  from a redeploy.
- Keep at least the dump taken immediately before each `migrate --force` run, until the next
  successful deploy is confirmed healthy.

## 8. Deployment procedure (manual; no CI/CD is configured in this repo)

1. Take the backup in section 7.
2. On the server: `git fetch origin && git checkout main && git reset --hard origin/main`
   (only ever reset to a commit already verified here — never to a local, unpushed change).
3. `composer install --no-dev --optimize-autoloader`
4. `npm ci && npm run build`
5. `php artisan migrate --force`
6. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
7. Reload PHP-FPM (`systemctl reload php8.3-fpm` or equivalent) and the queue worker if one
   is running, so cached config and new code take effect.
8. Re-run the smoke test from checklist item 12.

## 9. Rollback procedure

1. `php artisan config:clear` (undo cached config pointing at the bad release first).
2. `git checkout v1.0.0` (or whichever tag was live immediately before this deploy).
3. `composer install --no-dev --optimize-autoloader && npm ci && npm run build`
4. If this deploy's migrations must also be undone: restore the database dump taken in
   step 1 of section 8, rather than running `migrate:rollback` against live data — both
   migrations in section 5 are additive, so leaving them applied alongside a rolled-back
   codebase is also safe if a full restore isn't warranted.
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache`, reload
   PHP-FPM.

## 10. Status

**READY TO DEPLOY.** Codebase, migrations, test results, and feature-flag defaults are all
verified from the repository and are sound. Nothing in this document required SSH or a live
deployment action — section 4's pre-flight checklist is ops work to perform on the VPS itself,
most importantly: create the real `.env`, confirm GD/WebP support with Hostinger, and add the
cron entry for the scheduler (without it, data-retention/erasure and Phase 2 reminders
silently never run).
