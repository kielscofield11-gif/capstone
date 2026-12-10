# Barangay Information Management System

A Laravel-based system for managing barangay residents, households, blotter records, document requests, reports, and audit logs.

## Requirements

- PHP 8.2+
- Composer
- MySQL/MariaDB for the application
- SQLite extension for the test suite

## Local setup

```bash
composer install
copy .env.example .env       # Windows
# cp .env.example .env       # macOS/Linux
php artisan key:generate
```

Update the database values in `.env`, create the database, then run:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

The seeder creates two role accounts: `secretary@barangay.gov` and `captain@barangay.gov`. Their passwords are read from `SEED_SECRETARY_PASSWORD` and `SEED_CAPTAIN_PASSWORD` in `.env` — set your own values there before running `migrate --seed` (the example file leaves them blank on purpose). Change them before seeding any shared or production environment. If they are omitted, Laravel generates random passwords for the seeded users.

## Testing

```bash
php artisan test
```

Tests use an in-memory SQLite database and do not require the application database.

## Production deployment

Generic instructions follow. For shared hosts or PaaS platforms with no SSH/CLI
(e.g. InfinityFree, Wasmer Edge), see [Shared hosts without CLI](#shared-hosts-without-cli)
below — the generic steps apply, except migrations and the scheduler run through
token-guarded endpoints instead of `php artisan` on the server.

### Server requirements

- PHP 8.2+ with the `dom`, `fileinfo`, `gd`, `mbstring`, `openssl`, `xml`, `zip`, and `zlib` extensions
- MySQL 5.7+/8.0+ or MariaDB 10.4+
- Composer 2
- HTTPS certificate
- Web server document root pointed at `public/`
- Write access for the web server user to `storage/` and `bootstrap/cache/`
- Cron (only needed for the daily reminder job)

### First deployment

1. Clone the repository and install production dependencies:

   ```bash
   git clone <repository-url> barangay-ims
   cd barangay-ims
   composer install --no-dev --optimize-autoloader
   ```

2. Create the environment file and application key. Start from
   `.env.production.example` (not `.env.example`, which contains local
   development values). Fill in the real database and mail settings, and set
   `APP_URL` to the public HTTPS URL.

   ```bash
   cp .env.production.example .env
   php artisan key:generate
   ```

   Keep `APP_ENV=production`, `APP_DEBUG=false`, and
   `SESSION_SECURE_COOKIE=true`. Never commit the resulting `.env`.

3. Back up any existing database, then apply migrations. Do not use
   `migrate:fresh` or `migrate:refresh` on a live database.

   ```bash
   php artisan migrate --force
   ```

4. Create the initial accounts once. Set strong `SEED_*` passwords in `.env`,
   run the seeder, then remove the passwords and refresh the config cache.
   `DatabaseSeeder` uses `updateOrCreate` and resets those passwords every time
   it runs, so do not run it on later deployments. Keep `SEED_MOCK_DATA=false`
   in production.

   ```bash
   php artisan db:seed --force
   ```

5. Link storage and build production caches:

   ```bash
   php artisan storage:link
   php artisan optimize
   ```

6. Point the web server document root at `public/`. Apache uses the included
   `public/.htaccess`; for Nginx, route requests to `public/index.php` and deny
   access to everything outside `public/`.

7. Add the scheduler cron entry so reminders are generated daily:

   ```cron
   * * * * * cd /path/to/barangay-ims && php artisan schedule:run >> /dev/null 2>&1
   ```

### Every deployment

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

### Post-deployment verification

- `GET https://your-host/up` returns a successful health response.
- `php artisan migrate:status` reports no pending migrations.
- Log in as the secretary (lands on the dashboard), as the captain (lands on
  reports; `/dashboard` is denied), and as a client (lands on the resident
  portal dashboard at `/portal`). Then create a resident, generate a document
  PDF, and run an export.
- Check that `storage/logs/` is writable and that uploaded document-template
  logos are served from `/storage/...`.

### Deployment notes

- If the app runs behind a reverse proxy or CDN, configure trusted proxies in
  `bootstrap/app.php` so generated URLs use HTTPS.
- The UI loads Tailwind CSS, Alpine.js, and Google Fonts from public CDNs. The
  browser needs internet access for styling and interactivity. For offline
  deployments, compile and serve these assets locally.
- Hosts that block symlinks (InfinityFree) cannot run `storage:link`. Set
  `PUBLIC_DISK_IN_WEBROOT=true` in `.env` there so uploads are stored in a real
  `public/storage` folder instead of `storage/app/public`.

## Shared hosts without CLI

Some hosts (InfinityFree, Wasmer Edge) have no SSH, Composer, or cron. Two
token-guarded endpoints replace the missing CLI; both are disabled unless
their token is set, and both are read through `config/deploy.php` so they keep
working after `config:cache`.

1. **Migrations without CLI:** copy `deploy/infinityfree-setup.php` into the
   web root as `setup.php` (for InfinityFree: next to `index.php` in
   `htdocs/`; for Wasmer Edge: into `public/`), set `SETUP_TOKEN` to a long
   random value in the environment, then visit `/setup.php?token=<SETUP_TOKEN>`.
   Add `&seed=1` on the first run to create the initial accounts. **Delete
   `setup.php` from the web root immediately after use** — it can reset the
   seeded account passwords. The file is deliberately not tracked in `public/`.
2. **Auto-setup (Wasmer Edge):** set `AUTO_SETUP=true` (plus both
   `SEED_*_PASSWORD` values) in the dashboard environment and redeploy.
   The first web request then runs pending migrations and seeds the initial
   secretary/captain accounts — but only while no user exists yet, so later
   deploys never reset passwords. Set `AUTO_SETUP=false` after the first
   successful sign-in. (Skipping both this and `setup.php` leaves an empty
   database: the login page loads, but signing in 500s on the missing
   `users` table.)
3. **Scheduler without cron:** set `SCHEDULER_TOKEN` and point an external
   cron service (e.g. cron-job.org) at
   `https://<your-host>/scheduler/run?token=<SCHEDULER_TOKEN>` every minute so
   `reminders:generate` runs. Leave `SCHEDULER_TOKEN` empty to keep the
   endpoint permanently disabled.

Notes for these hosts:

- Hosts that block symlinks cannot run `storage:link`, so uploads must live in
  a real `public/storage` folder: set `PUBLIC_DISK_IN_WEBROOT=true`.
- Do not run `config:cache` on hosts where `.env` changes are the only way to
  update configuration.

## Security

Never commit `.env`, generated Laravel cache files, database credentials, or production keys. Configure those values through the deployment environment.
