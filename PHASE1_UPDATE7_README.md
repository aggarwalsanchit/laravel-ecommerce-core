# Phase 1 — Update 7: deployment and final verification

**Scope:** cumulative Update 6 plus deployment hardening and operational checks. Release candidate for a portfolio/demo installation, not a commercial marketplace. No new database migrations. Stripe, PayPal and new refund functionality remain Phase 2. Live bank payouts, shared-payment refund allocation, live dispute handling, statutory GST invoicing and runtime validation remain unresolved. No real payments should be accepted in this release.

## Packages
Install incremental Update 7 only after Update 6, or use the cumulative patch on the original `resources(2).zip` project. Both contain changed/new files only, not full application source, dependencies, uploads, or credentials. Preserve `.env`, APP_KEY, database and media. The production example is a template, not a replacement for `.env`.

## 1. Validate on a disposable local/staging clone first
Use PHP 8.4/8.5 with PDO MySQL, PDO SQLite for PHPUnit, GD with WebP, mbstring, cURL, DOM/XML, fileinfo, OpenSSL and ZIP. Check CLI and PHP-FPM configuration separately. Install dependencies using the lock file. Dompdf is missing from the uploaded composer.lock: if not already installed on your machine, run `composer require dompdf/dompdf` on the development copy, verify it, and retain the resulting composer.json and composer.lock. Do not ignore platform requirements or run a blind composer update on production.

```
composer install
composer require dompdf/dompdf
composer audit --locked
php artisan optimize:clear
php artisan migrate
php artisan permission:cache-reset
php artisan view:cache
php artisan app:audit-routes
php artisan test
php artisan app:check-health
php artisan notifications:audit-delivery
```
Only run tests on an isolated development copy with disposable data. PHPUnit currently forces SQLite memory; real MySQL concurrency/migration verification requires a separate disposable MySQL database. Existing application tests and new policy PHPUnit cases were not executed here.

## 2. Hosting and storage
Use a Linux host with HTTPS, persistent MySQL, persistent application storage, SMTP, cron and a supervised worker. The existing Dockerfile/docker-compose.yml are legacy development files and are not production deployment recipes. The included native Apache/Nginx examples need real paths, TLS certificates and PHP handler configuration. For managed hosting (including Render), arrange equivalent services and persistent volumes; do not assume a free service supplies cron, worker or persistent media.

Serve only `public/`. Never serve the repository root. Disable script execution in uploads, deny dotfiles, keep database backups and private verification documents out of webroot. Set least-privilege file ownership; never chmod 777. Use a single server or shared persistent storage; the app currently explicitly uses local public and private disks, not transparently S3.

**Important:** the uploaded archive contains a physical `public/storage` directory and `storage/app/public`. Before `php artisan storage:link`, back up both directories, compare their contents (e.g. `rsync -avnc public/storage/ storage/app/public/`), manually reconcile conflicts and copy missing files into `storage/app/public`. Move the old `public/storage` directory to a private backup location outside webroot. Only then run `php artisan storage:link`. Verify that the link resolves exclusively to `storage/app/public`, not private storage. Windows junctions may require separate validation; the deployment command expects a symbolic link on the Linux host.

If using optional Vite assets, generate and retain the npm lock file in development, build with `npm ci && npm run build`, and ship the build. The default storefront uses existing static assets; realtime notification Vite integration remains disabled. Remove stale `public/hot` files before deployment.

## 3. Environment
Use `.env.production.example` as a reference. Keep existing APP_KEY on an existing installation; for a genuinely new empty database only, generate a fresh key once. Store a protected backup of APP_KEY separately from the encrypted data backup. Do not commit .env.

Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `PHASE1_HOSTED_DEMO=true`, database-backed encrypted secure sessions, database cache and database queue, `DB_QUEUE_RETRY_AFTER=120`, daily logs, verified SMTP sender, and `SETTLEMENT_SIMULATION_ENABLED=false`, `ROUTE_TEST_ENABLED=false`. Use verified TLS for a remote MySQL provider and check `php artisan app:check-database --require-tls`. TLS encryption alone is not proof of identity verification; configure the provider CA and client settings.

Start with `RAZORPAY_ENABLED=false`. For a hosted **test-only, single-shop** checkout, set it true with rzp_test_ credentials and the correct test webhook secret. Multi-shop online checkout and test Route/simulation remain restricted to local/testing. New runtime policy blocks live keys in every environment and requires an explicit hosted demo flag in production. Do not apply this release over an existing live-payment installation or switch gateway accounts while transactions are unresolved. This policy covers the inspected platform gateway entry points, not an independent security certification.

A demo banner appears in the storefront when the flag is set. Use fictitious customer information, no real orders/deliveries, no live payouts. Keep staging private or restricted to testers until mail and security checks pass. Do not publicly distribute a privileged super-admin login, use actual vendor KYC data, or share real SMTP/payment secrets. Use dedicated least-privilege demo accounts with sanitized data and an explicit reset/retention policy.

## 4. Mail and webhook
Configure authorized SMTP host, port, credentials, sender and scheme (as required by the provider). Configure SPF, DKIM and DMARC through the provider/DNS. Do not use the log mailer for password reset links/OTP; the production check requires direct SMTP. Verify actual inbox delivery with `php artisan app:check-phase1 --send-test=your-controlled-email@example.com`. Test password reset, registration verification, guest OTP, all order events and PDF attachments. A successful SMTP send does not prove delivery to inbox.

Test webhook URL: `https://YOUR-DOMAIN/webhooks/razorpay`. Configure the existing signed payment, dispute, subscription and refund status events in the test account as applicable. Verify test capture, failed payment, duplicate webhook, wrong signature and reconciliation; do not enable live credentials. Keep the existing basic refund protections, investigate unresolved captures manually, and defer new refund automation.

## 5. Deployment sequence
1. Snapshot release source, database, storage and secrets securely; test restore to separate infrastructure. Pause incoming traffic and coordinate worker/scheduler stop (finish current jobs and gateway requests; investigate uncertain operations).
2. Deploy the reviewed files, install the verified lock file (`composer install --no-dev --prefer-dist --optimize-autoloader`), `composer check-platform-reqs --no-dev`, verify permissions. On a new DB review reference seeders individually and run `php artisan app:create-initial-admin` after roles exist; never run demo seeders on production. Do not seed/reset an existing database.
3. `php artisan optimize:clear`, `php artisan down`, `php artisan migrate --force`, `php artisan permission:cache-reset`. If migration fails, remain in maintenance; do not blindly roll back or restore a DB over newer payments.
4. Verify storage link. Run `bash deployment/release-check.sh`. This runs route, health, security, phase1 and deployment checks, schedule list and Blade/config cache commands. It fails nonzero on failed checks; it does not bring the site up. Run Composer audit independently before deployment.
5. Restart supervised queue workers and scheduler; `php artisan queue:restart`, `php artisan up`. Run `bash deployment/smoke-check.sh https://YOUR-DOMAIN` and `php artisan app:check-deployment --monitor` after the scheduler has run. Verify actual workflows before exposing the demo. If checks fail, restrict traffic and investigate.

## 6. Background services and monitoring
Use one scheduler (cron `schedule:run` every minute or a supervised `schedule:work`, not both). Use one supervised database queue worker listening to `default,notifications`: `php artisan queue:work database --queue=default,notifications --sleep=3 --tries=3 --timeout=60 --max-time=3600`. Set retry_after > timeout. Updated examples: `deployment/cron.example`, `deployment/marketplace-worker.conf.example`. Durable notification outbox is delivered by scheduler separately from the queue. Preserve existing payment, analytics and subscription tasks. Scheduler heartbeat is recorded each minute in cache; heartbeat proves scheduler ran, not individual task success. Monitor process supervisor, logs and disk space separately.

```
php artisan app:check-deployment
php artisan app:check-deployment --monitor
php artisan notifications:audit-delivery
php artisan queue:failed
php artisan schedule:list
```
Monitor mode fails if heartbeat is stale, unresolved failed jobs exist or old sending email records exist. Inspect individual failures before retrying; never blindly replay payment jobs or ambiguous SMTP sends. `/up` is a lightweight boot/liveness endpoint, not a database or finance readiness check. The HTTPS smoke script checks home and `/up` and denial of common sensitive paths, not exhaustive security.

## 7. Backups and rollback
Existing `deployment/backup.sh.example` uses private paths, MySQL option file, compressed DB/storage archives, checksums and a lock. Configure credentials outside repo with restricted permissions; run under a dedicated account. Check database dump options against your provider/client. Schedule backups, keep encrypted offsite copies and monitor success. A DB and storage snapshot may not be mutually consistent during writes; use a controlled quiet period for critical restore points. Store source/lock files and APP_KEY securely separately.

`bash deployment/restore-check.sh /private/backup/TIMESTAMP` verifies archive integrity only; it never imports or extracts files. Restore on an isolated database and storage volume and check order/payment links, file counts and encrypted fields. Record recovery time. For rollback, stop writes, keep both current and previous snapshots, reconcile any gateway changes after backup, and restore coordinated source/database/storage only after review. Do not use automatic destructive down-migrations in production.

## 8. Final acceptance checklist (manual)
- Dependency audit clean, migrations on MySQL staging, all PHPUnit tests and Blade cache pass.
- Customer/vendor/admin login, password reset and email verification, session separation, cross-shop requests denied.
- Product upload, private KYC file access, guest checkout, separate billing address, cart/stock concurrency, coupons, valid/invalid/duplicate payment callbacks.
- Test COD and test Razorpay single shop on hosted demo; combined payment and test Route on local/testing only.
- Order confirmed only after verified payment; commission/subscription terms preserved; test settlement eligibility, CSV/PDF export, receipt attachments.
- All emails actually received; scheduler, worker, outbox retry behavior verified.
- Analytics counters/backfill and shop isolation; check admin/vendor layouts on desktop/mobile/dark mode.
- HTTPS smoke, no public secrets, browser console and network errors reviewed, restore drill passed, logs/alerts and storage persistence verified.

## Validation performed in container
443 PHP files syntax checked, 11 standalone gateway policy cases passed, four shell scripts parsed (including existing backup script). Composer manifest validation succeeded with warning about exact Razorpay version; Composer audit attempted and failed because Packagist DNS is inaccessible. Composer dependencies, required PHP database/image/XML extensions, web server config validation and actual hosted service are unavailable here. No Laravel integration test, MySQL migration, SMTP delivery, real Razorpay transaction, actual backup restore, or live browser smoke test was executed. No production deployment performed. Update 7 is delivered, but Phase 1 remains a release candidate until the checklist passes. Live commerce is explicitly blocked and GST readiness remains draft.
