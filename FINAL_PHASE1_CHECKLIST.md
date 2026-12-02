# Phase 1 release handoff — 12E

Delivery complete in the planned sequence; production acceptance remains open. Native PHP only. No hosting purchased, no runtime certification.

## Local Windows CMD (development only)

```cmd
cd /d H:\laravel\laravel-ecommerce-core
php artisan optimize:clear
php artisan app:audit-routes
php artisan migrate:status
php artisan schedule:list
php artisan view:cache
php artisan route:cache
php artisan optimize:clear
php artisan app:check-database
```

Install development dependencies with `composer install` if needed. Follow REGRESSION_TESTING.md; verify isolated test connections and remove live credentials before running `php artisan test --filter=MarketplaceRegressionTest` and `php artisan test --filter=OrderWorkflowPolicyTest`. Never use migrate:fresh on a valuable database. No permanent local workers.

## Native hosting release sequence

- [ ] Select PHP 8.5 hosting with required Composer extensions, MySQL/InnoDB, SSH, HTTPS, persistent storage, cron and public-only webroot. Verify actual provider limits.
- [ ] Test release in private staging, including complete migrations and MySQL concurrency tests. Review `composer audit` and `npm audit` with development dependencies installed.
- [ ] Back up existing database, storage and application key; verify restore on separate staging. Stop writers, including workers and cron, for coordinated backups. Plan webhook downtime and reconciliation.
- [ ] Install reviewed release from version control, excluding secrets, logs, private files and demo data. Preserve existing APP_KEY; generate once with `php artisan key:generate` only for a new installation with no encrypted data.
- [ ] Configure production environment from .env.production.example (do not overwrite local .env). Set APP_ENV=production, APP_DEBUG=false, HTTPS APP_URL, unique session settings per project, dedicated database credentials, secure cookies and database queue/cache/session. External DB: provider CA, hostname verification and TLS. Keep gateway and email disabled initially.
- [ ] Run `composer install --no-dev --optimize-autoloader` and `composer check-platform-reqs --no-dev`. Build assets using `npm ci` when reviewed lock exists, otherwise `npm install` and retain lock; `npm run build`. Build locally if hosting lacks Node.
- [ ] Run `php artisan optimize:clear`, `php artisan app:check-database` (add --require-tls for external DB), `php artisan migrate --force`, `php artisan migrate:status`. On empty installation only follow MYSQL_HOSTING_DEPLOYMENT.md for individual reviewed seeders and app:create-initial-admin. Never run full production seeder or use demo passwords.
- [ ] Run `php artisan storage:link` if link absent; verify target, private files and non-executable upload storage. Remove obsolete public/robots.txt if still present so dynamic route works.
- [ ] Run `php artisan app:audit-routes`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`, `php artisan schedule:list`. Investigate failures before exposure.
- [ ] Configure cron and one appropriate queue processing method using BACKGROUND_SERVICES_DEPLOYMENT.md; restart existing workers with `php artisan queue:restart` and verify they return. Configure backup script and offsite encrypted copies per STORAGE_BACKUP_DEPLOYMENT.md.
- [ ] Verify /up, HTTPS, login, tenant isolation, guest recovery, checkout, cancellation, exchanges, stock and coupons, sitemap and media. Test Razorpay only in test mode with signed webhook events documented in PRODUCTION_DEPLOYMENT.md (including payment.failed). Keep live payments disabled until reconciliation and refund tests pass.
- [ ] Verify SMTP delivery, duplicate enqueue, temporary retry and ambiguous delivery handling before enabling mail. Review failed jobs individually. Do not blindly retry financial or ambiguous mail operations.
- [ ] Confirm rollback plan, monitor logs and reconcile payment events after release. Enable public traffic only after acceptance. For portfolio demo use synthetic data, restricted privileges and no live payments or real verification documents.

## Open acceptance gates
PHP lint and archive checks previously reported are not runtime results. PHPUnit, Blade compilation, full migration/seed execution, MySQL locking, cross-tenant authorization, browser security, Razorpay and SMTP integration, hosting TLS, cron and backup restore remain unverified. Four legacy view references and two namespace/path inconsistencies remain documented. See CODE_AUDIT_ISSUES.md. No automatic historical stock repair, late capture refunds or gateway-started cancellation. Keep exchanges disabled until recovery and runtime checks pass.


## Phase 1 loader and final stabilization update

Additional loader/catalog fixes included in final update; Phase 1 acceptance not yet signed off. Run regression and checkout tests, verify admin/vendor order menu, demo seeding, backup/restore and loader before Phase 2.


## Panel UI and dashboard stabilization (latest source: `.env.zip`)
- Shared management overlay now uses a 90% dark background and standalone white CSS spinner. The incoming loader starts before the sidebar is parsed and waits for DOM and Tabler font readiness (12-second fail-safe); navigation shows immediately and back/forward-cache restoration clears it. AJAX remains non-blocking with request accounting and timeout. Downloads and automatic notification GET polling are excluded.
- Preload the exact local Tabler WOFF2 URL; keep normal Laravel navigation and existing theme styles; no SPA or new dependency. Local bundled jQuery and local SweetAlert replace duplicate external scripts. Stable asset URLs allow browser caching; a full HTML navigation still occurs. Loader CSS/JS version query updated to v=2.
- Added missing Products-style headers on 23 pages; all 174 direct management layout pages have a heading. Corrected 196 literal unsupported Tabler icon occurrences in 87 Blade files; 32 plain hover listing tables standardized; backend Bootstrap pagination; specialized detail tables intentionally retained. Removed rendered sample-only Boron links pointing to absent static HTML; kept actual application links. Corrected shared header/guard routing, flag paths, default avatar and stale authentication logo paths.
- Both dashboards use live database metrics, recent tables, order/payment status, 30-day order-created and net-recorded-payment graphs; vendor data is scoped to its shop and only available to verified shops with module permissions. Admin metrics honor relevant permissions; customer data only for super admin. Net payments are not profits, cash-flow timing, or withdrawable funds. Replacement credit is not counted as a new purchase.
- Verification: 369 PHP syntax passes, Node syntax passes, 6 isolated loader tests pass, static literal asset/icon/include checks pass. No installed Laravel vendor directory/live DB/browser integration; runtime testing remains pending. Three legacy unused controller view references and their namespace/schema inconsistencies remain documented; no financial recovery logic changed.
- Install: extract into project root; `php artisan optimize:clear`, `php artisan app:audit-routes`, `php artisan view:cache`, `php artisan optimize:clear`, `php artisan test`; optionally `node --test tests/Browser/panel-loader.test.cjs`. No migration, reseed, new dependencies, build, or env change for this patch. Hard refresh once (Ctrl+F5).
