# Native PHP deployment — Phase 1 / 12A (revised)

This supersedes the Docker-based 12A package. No container is required. Existing Docker files from the original project may remain unused. If the Docker patch was applied, its deployment documentation is superseded by this guide; do not use its startup script. This package does not delete files.

## Hosting requirements
Use PHP 8.5 (matching local development), Composer 2, MySQL with InnoDB, HTTPS, persistent storage, cron and CLI access. Check both web and CLI PHP versions. Enable PDO MySQL, GD with JPEG/PNG/WebP, curl, mbstring, openssl, fileinfo, tokenizer, XML/DOM, ctype, filter, session and zip. Use `composer check-platform-reqs --no-dev` to verify the actual locked dependencies. Node 22.12+ is recommended for Vite 7; build locally if hosting lacks Node. Do not expose the project root. Choose a host supporting a custom document root and safe upload storage; otherwise do not deploy there.

## Release preparation (local Windows CMD)
From the project root, run the isolated tests described in REGRESSION_TESTING.md, then:

```cmd
php artisan optimize:clear
php artisan app:audit-routes
npm install --package-lock-only
npm ci
npm run build
```

Commit the reviewed package-lock.json and composer.lock. Review `composer audit` and `npm audit`. Build assets into public/build and include that directory in the release even though it is ignored by Git. Never upload public/hot. Exclude local .env, logs, caches, database dumps, source bundles, private documents, local test uploads and node_modules. Git ignore does not remove previously tracked secrets: inspect tracked files and rotate any exposed credentials.

## Server setup (Linux shell, example paths)
Upload source outside public_html, e.g. /home/account/marketplace, and set the domain document root to /home/account/marketplace/public. Do not move index.php into the project root. For Apache use the existing public/.htaccess with mod_rewrite and appropriate AllowOverride; for Nginx use try_files $uri $uri/ /index.php?$query_string and route only index.php to PHP-FPM. Disable directory listing and script execution in public/storage and all other writable public upload directories; verify server rules before enabling uploads. Private verification storage must never be linked publicly. Ask the host to configure these rules if you lack access.

Create .env from .env.production.example on the server only, set the actual HTTPS URL and database credentials, restrict file access to the application user, and keep APP_DEBUG=false. Use a new APP_KEY only for a genuinely new installation; preserve the original key when moving encrypted data. Never regenerate a deployed key casually.

```sh
cd /home/account/marketplace
composer install --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs --no-dev
# NEW installation only, if APP_KEY is empty:
# php artisan key:generate
php artisan optimize:clear
php artisan migrate:status
php artisan migrate --pretend
# After backup and review, during deployment:
# php artisan migrate --force
php artisan storage:link
php artisan app:audit-routes
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan schedule:list
```

On an empty database migrate:status or migrate --pretend may require creating the migration repository; review migration files first. Never run migrate:fresh or the full DatabaseSeeder on production. Initial production account and catalog provisioning require a separately reviewed procedure; demo credentials must not be exposed. Set storage and bootstrap/cache writable by the PHP service account, not world-writable. Check public/storage points only to storage/app/public. Persist both public and private storage across releases. Configure provider CA using MYSQL_ATTR_SSL_CA for remote MySQL; verify TLS and hostname with the chosen provider in 12B. Do not trust arbitrary forwarded headers; proxy configuration depends on host. The existing /up endpoint is a basic application health check, not proof of database or payment health.

Use deployment/php-production.ini.example as a hosting settings reference, not an automatic override. PHP limits are ceilings, not a guarantee every image can be decoded within memory. Verify GD and actual upload behavior. Keep Razorpay and email disabled until test-mode and SMTP checks pass. The array mailer is non-delivering; change to real SMTP only when ready. Do not enable Reverb until configured. Cron and worker setup follows in 12C; no permanent local processes needed.

## Release gates
Run all 11E tests locally, MySQL concurrency and browser checks, route/view/config cache commands, HTTPS and cookie checks, public/private upload access tests, backups and restore rehearsal. Verify /up and actual database-backed pages. Native server runtime and provider-specific settings have not been tested here. No schema or application changes in this package.


## Update 12B — Native hosting and MySQL
See MYSQL_HOSTING_DEPLOYMENT.md for the existing CA configuration, private database diagnostic, and interactive initial administrator creation. No Docker, schema changes or automatic production seeding. Live hosting, TLS and runtime verification remain pending. Never use default demo credentials or full production reseeding.


## Update 12C — Native background services
See BACKGROUND_SERVICES_DEPLOYMENT.md and deployment/cron.example / marketplace-worker.conf.example. Existing scheduler and outbox retained; optional bounded shared-host queue drain or VPS Supervisor worker, not both. Database queue retry_after 120 seconds in production example, worker timeout 60 seconds. No local permanent workers, application changes or migrations. Provider cron, worker runtime and delivery verification pending. Review failed jobs individually; never blindly retry ambiguous payments or emails.


## Update 12D — Storage and backup readiness
See STORAGE_BACKUP_DEPLOYMENT.md and deployment/backup.sh.example / mysql-backup.cnf.example. Existing public/private/verification disks retained. Native Linux backup template covers MySQL and storage/app, with checksums and private destination; offsite encryption, coordinated snapshot, retention, restore drills and server hardening require operator setup. No application or schema changes. No live backup or restore verified. Existing pending tasks remain open.


## Update 12E — Phase 1 handoff
Native PHP deployment documentation delivery complete; runtime acceptance remains open. See FINAL_PHASE1_CHECKLIST.md and PHASE2_IMPLEMENTATION_PLAN.md. No application changes, migrations, live deployment or tests executed in this documentation update. Existing pending items remain open; no Docker required.
