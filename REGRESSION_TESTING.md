# Phase 1 — 11E regression testing

Apply after 11D. This package adds 12 targeted tests; it does not modify application code, migrations, seeders or existing tests. The new class uses a dedicated in-memory SQLite connection and minimal fixture tables (the outbox uses its actual migration). It does not run RefreshDatabase, full migrations, real SMTP or gateway calls. These are contract tests, not full end-to-end tests.

## Local Windows CMD

Check PHP extensions (`php -m`): pdo_sqlite, sqlite3, dom, xml, xmlwriter, mbstring and other Composer requirements. Enable missing extensions in the CLI php.ini (`php --ini`). Install development dependencies if absent (`composer install`, not --no-dev). Clear cached configuration (`php artisan optimize:clear`). Ensure APP_ENV testing and no production credentials in the testing environment. Run:

```cmd
php artisan test --filter=MarketplaceRegressionTest
php artisan test --filter=OrderWorkflowPolicyTest
```

Do not run the entire existing suite against a production or development database. The existing ExampleTest requests the database-backed homepage and may fail without a fully migrated test database. Do not run migrate:fresh on your normal database. Use a disposable separate MySQL database for full migration and concurrency tests; verify its connection before any destructive command. SQLite does not reproduce MySQL row locking or all schema behavior.

## Release gates (not executed)

- Run the new tests and existing order policy tests; investigate all failures.
- Run app:audit-routes, view:cache, route:cache, migrate:status, schedule:list, composer audit and npm audit; clear caches for development.
- With two verified shops and staff roles, test cross-shop reads/writes, role escalation, inactive accounts, separate browser sessions, CSRF and upload rejection.
- On disposable MySQL, test simultaneous last-unit checkout, duplicate checkout tokens, coupon limits, rollback and cancellation stock restoration exactly once. Verify full migrations and seed order without city seeding.
- In Razorpay test mode, test capture, invalid signature/amount, duplicate webhook, failed attempt retry, late capture and refund. Do not automatically cancel started gateway orders.
- Test guest recovery, registered order access, exchange replacement and expiry, COD fulfillment and commission snapshots.
- Test SMTP temporary rejection, backoff, interrupted delivery, duplicate events and manual retry; use log mailer for ordinary local tests.
- Verify public webroot, no executable uploads, debug disabled, HTTPS, secret handling, backups, scheduler and worker configuration before public deployment.

## Verification limits

PHP syntax checked; PHPUnit not executed: available project lacks vendor dependencies and PHP lacks SQLite and XML extensions. No runtime pass or production security certification claimed. The test fixtures intentionally cover narrow contracts rather than full database schema. Existing advanced code remains untouched. Full payment, notification, role/permission, stock and checkout integration tests remain release gates.


## Revised Phase 1 — 12A: native PHP deployment
Docker deployment is superseded by native PHP hosting. See NATIVE_PHP_DEPLOYMENT.md, .env.production.example and deployment/php-production.ini.example. No application or schema changes. PHP 8.5, Composer, MySQL, HTTPS, persistent storage and cron required; provider-specific TLS, proxy, worker and backup setup pending. No production runtime verification. Existing pending tasks remain open.


## Update 12B — Native hosting and MySQL
See MYSQL_HOSTING_DEPLOYMENT.md for the existing CA configuration, private database diagnostic, and interactive initial administrator creation. No Docker, schema changes or automatic production seeding. Live hosting, TLS and runtime verification remain pending. Never use default demo credentials or full production reseeding.


## Update 12C — Native background services
See BACKGROUND_SERVICES_DEPLOYMENT.md and deployment/cron.example / marketplace-worker.conf.example. Existing scheduler and outbox retained; optional bounded shared-host queue drain or VPS Supervisor worker, not both. Database queue retry_after 120 seconds in production example, worker timeout 60 seconds. No local permanent workers, application changes or migrations. Provider cron, worker runtime and delivery verification pending. Review failed jobs individually; never blindly retry ambiguous payments or emails.


## Update 12D — Storage and backup readiness
See STORAGE_BACKUP_DEPLOYMENT.md and deployment/backup.sh.example / mysql-backup.cnf.example. Existing public/private/verification disks retained. Native Linux backup template covers MySQL and storage/app, with checksums and private destination; offsite encryption, coordinated snapshot, retention, restore drills and server hardening require operator setup. No application or schema changes. No live backup or restore verified. Existing pending tasks remain open.


## Update 12E — Phase 1 handoff
Native PHP deployment documentation delivery complete; runtime acceptance remains open. See FINAL_PHASE1_CHECKLIST.md and PHASE2_IMPLEMENTATION_PLAN.md. No application changes, migrations, live deployment or tests executed in this documentation update. Existing pending items remain open; no Docker required.


## Consolidated Phase 1 update 13
See `PHASE1_CONSOLIDATED_UPDATE.md` for applied fixes, installation, and unresolved release blockers. Static syntax validation only; runtime acceptance remains pending. Demo seeders are local/testing only; location import requires empty tables.


## Phase 1 loader and final stabilization update

Loader tests: `node --test tests/browser/panel-loader.test.cjs` (6 isolated mocked tests passed). Optional Chromium smoke test `python tests/browser/panel-loader-smoke.py` requires Python Playwright and CHROMIUM_PATH; browser navigation was blocked by this environment, so real-browser result is unverified. Run Laravel tests locally; PHP 8.4 CLI available here lacks required project PHP 8.5/extensions and installed vendor dependencies.


## Panel UI and dashboard stabilization (latest source: `.env.zip`)
- Shared management overlay now uses a 90% dark background and standalone white CSS spinner. The incoming loader starts before the sidebar is parsed and waits for DOM and Tabler font readiness (12-second fail-safe); navigation shows immediately and back/forward-cache restoration clears it. AJAX remains non-blocking with request accounting and timeout. Downloads and automatic notification GET polling are excluded.
- Preload the exact local Tabler WOFF2 URL; keep normal Laravel navigation and existing theme styles; no SPA or new dependency. Local bundled jQuery and local SweetAlert replace duplicate external scripts. Stable asset URLs allow browser caching; a full HTML navigation still occurs. Loader CSS/JS version query updated to v=2.
- Added missing Products-style headers on 23 pages; all 174 direct management layout pages have a heading. Corrected 196 literal unsupported Tabler icon occurrences in 87 Blade files; 32 plain hover listing tables standardized; backend Bootstrap pagination; specialized detail tables intentionally retained. Removed rendered sample-only Boron links pointing to absent static HTML; kept actual application links. Corrected shared header/guard routing, flag paths, default avatar and stale authentication logo paths.
- Both dashboards use live database metrics, recent tables, order/payment status, 30-day order-created and net-recorded-payment graphs; vendor data is scoped to its shop and only available to verified shops with module permissions. Admin metrics honor relevant permissions; customer data only for super admin. Net payments are not profits, cash-flow timing, or withdrawable funds. Replacement credit is not counted as a new purchase.
- Verification: 369 PHP syntax passes, Node syntax passes, 6 isolated loader tests pass, static literal asset/icon/include checks pass. No installed Laravel vendor directory/live DB/browser integration; runtime testing remains pending. Three legacy unused controller view references and their namespace/schema inconsistencies remain documented; no financial recovery logic changed.
- Install: extract into project root; `php artisan optimize:clear`, `php artisan app:audit-routes`, `php artisan view:cache`, `php artisan optimize:clear`, `php artisan test`; optionally `node --test tests/Browser/panel-loader.test.cjs`. No migration, reseed, new dependencies, build, or env change for this patch. Hard refresh once (Ctrl+F5).
