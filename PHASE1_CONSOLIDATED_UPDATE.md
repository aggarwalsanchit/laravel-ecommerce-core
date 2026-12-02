# Phase 1 consolidated stabilization (13)

Base: latest database.zip. Copy replacement files over the project after backing up source and database. No migration or reseeding required. No private files included.

## Windows CMD

```cmd
php artisan optimize:clear
if exist public\robots.txt del public\robots.txt
composer install
php artisan app:check-health
php artisan app:audit-routes
php artisan migrate:status
php artisan view:cache
php artisan route:cache
php artisan optimize:clear
php artisan test
composer audit
npm install --package-lock-only
npm ci
npm audit
npm run build
```

Review each result before proceeding. Do not run fresh migrations on a database containing data. Commit the generated npm lock after review. Composer is pinned to the existing locked Razorpay 2.9.3; no dependency upgrade or vulnerability audit was executed here. The test key is deliberately test-only; never use it in production. Clear cached configuration before running tests. Homepage test now runs migrations; SQLite compatibility and homepage response remain unverified.

## Changes
- Demo AdminSeeder and DatabaseSeeder refuse non-local/non-testing environments. Individual production seeders remain available. Existing demo credentials are not rotated by this update.
- Location import refuses any populated location table, imports countries/states in a transaction with foreign keys enabled, does not import cities. Run only on empty tables during exclusive provisioning. Existing partial imports require manual review; no automatic merge.
- Homepage discounted section uses verified visible simple products with compare_price > price > 0. This is a reference-price collection, not a new checkout discount. Tier/variant/automatic discount pricing is not changed.
- Apache routes robots.txt to Laravel even if static file remains; delete static file for Nginx and other hosts. Check response contains sitemap and exclusions.
- Super admin can resolve sending email older than one hour after stopping relevant workers and verifying provider outcome. Mark accepted as sent, confirmed not sent as failed; separate confirmed retry required. Unknown outcomes must remain sending. Audit notice recorded in application logs; not an immutable audit ledger.
- Read-only CLI health checks cover key, production debug, writable directories, DB and selected tables; not a complete health certification.
- Correct admin fallback image. Preserve existing design and code.

## Open release blockers
- Run all tests on local PHP/MySQL and isolated SQLite. Browser, role transitions, cross-tenant, checkout, stock/coupon concurrency, exchange, payment and SMTP integration acceptance remain open.
- Lost remote Razorpay order reference, late capture resolution and fair bounded reconciliation remain open; do not enable live payment until resolved. No unsafe retry or automatic cancellation added.
- Four legacy controller view references remain; verify route reachability before repair. Full pricing consistency, analytics exchange accounting, performance and security audit remain open.
- No npm lock generated in this environment; generate locally. No fresh dependency security audit performed.
- Do not distribute private documents, uploads, logs, env secrets, database backups or generated bundles. Keep live storage intact. Use tracked source export after checking tracked files for secrets. Native hosting only; no Docker or permanent local workers required.
