# Phase 1 stabilization — December 1, 2026

Source: resources(1).zip. This is a complete sanitized source snapshot, not a fully tested production release. Existing features retained. This update adds no migration, no new Composer package, and no automatic data conversion. Existing pending-task documents are historical; this file describes this update.

## Changes
- WebsiteHelper now uses the existing request-scoped settings lookup; global avatar and image helpers are loaded by Composer; removed literal output preceding PHP, imported Storage, corrected fallback image path.
- New website defaults use INR and COD; existing settings are not overwritten by WebsiteSettingSeeder. No automatic conversion of historical currency data.
- Three unused, conflicting/misplaced legacy controller files moved out of app/ into docs/legacy as text. Active admin and vendor product controllers retained. Static literal view scan of app/routes found no missing views.
- Session flash messages in the SweetAlert directive are JSON encoded instead of interpolated into JS string literals.
- Product detail simple and variant prices for quantity one use CheckoutPricingService; product cards explicitly show base price, and simple-product structured data uses the same detail price. Quantity-dependent prices and eligible discounts are recalculated at checkout. Listing sorting/filtering still uses base price; comparison and promotional prices need further review.
- Before creating a Razorpay order, persist an uncertainty marker in the existing gateway_response column and commit. A second request cannot create another gateway order while uncertain. Cancellation, automatic expiry and exchange reissue reject uncertain payments. A known reference can be attached by an authorized server operator; the remote receipt, amount, currency and local order state are checked. Unmatched captured webhook events are logged for review. No automatic late-capture refund or automatic clearing of ambiguity.
- New PHPUnit marker tests (not run here). Existing loader unchanged, six isolated Node tests passed.

## Install into existing Windows project
Back up source, database, .env, APP_KEY and storage first. Stop application writers, queue workers and scheduler before replacing code. Extract the ZIP into a separate folder for review, then copy source over the existing project. Preserve your .env, database and uploaded media. Do NOT run migrate:fresh or reseed existing business data. The archive intentionally omits uploaded documents, logos, logs, generated caches, dependencies and stale source bundles. No live credentials included. If overlaying, manually remove the following files from the old app tree (their source is retained under docs/legacy):

```
app/Http/Controllers/Vendor/VendorAttributeValueController.php
app/Http/Controllers/Vendor/VendorManagementController.php
app/Http/Controllers/Vendor/ProductController.php
```

Run each command from project root, stopping on any failure:

```cmd
composer install
composer dump-autoload -o
php artisan optimize:clear
php artisan migrate:status
php artisan migrate
php artisan app:check-health
php artisan app:audit-routes
php artisan view:cache
php artisan route:cache
php artisan optimize:clear
php artisan test
node --test tests/browser/panel-loader.test.cjs
composer audit
```

Run tests on an isolated environment without live credentials. Verify PHP extensions including PDO MySQL, PDO SQLite, GD, DOM, XML, XMLWriter, mbstring, curl, zip. The package does not include Composer vendor or node_modules. Existing npm lock is absent; review npm install output and retain a reviewed lock before npm ci/build. No forced updates to dependencies. For a fresh installation only, set environment, generate APP_KEY once, migrate and follow INSTALL.md and MYSQL_HOSTING_DEPLOYMENT.md. Never replace APP_KEY for an existing installation. Use local demo seeders only on disposable local databases.

## Payment recovery (test mode first)
Before restarting the old scheduler, examine historical pending Razorpay payments without references in the provider dashboard; older code did not record uncertainty and their safety cannot be inferred from a null reference. Use one gateway account per environment. Never recreate an order or release stock solely because a local reference is absent. A new uncertain row remains held for operator review even if network failure occurred before creation. If a verified matching remote order exists, run:

```cmd
php artisan payments:review-abandoned --hours=1
php artisan payments:recover-order LOCAL_PAYMENT_ID order_REMOTE_ID
```

Replace both placeholders with the actual verified identifiers. The command never creates a remote order. If multiple matches, no match, an already cancelled order, late capture, conflicting receipts, or a disputed account occurs, stop and reconcile manually; do not clear the marker or issue an unverified refund. This is a conservative recovery safeguard, not complete automated financial resolution. Reconciliation depends on actual Razorpay API behavior and must be tested with the locked SDK.

## Verification results and remaining acceptance gates
- PHP source syntax: 370 files passed (after moving third duplicate controller and adding one unit test; see final static report).
- Composer manifest and lock validation passed with warning for existing exact Razorpay pin. Platform check failed here for DOM, XML and XMLWriter; PDO database drivers and vendor dependencies also absent. No Laravel boot, PHPUnit, DB migrations, Blade compilation, route cache, or live browser tests executed.
- Node isolated loader tests: six passed. No browser integration result.
- Static literal view references and app class path/duplicate scan: no outstanding matches after the three legacy relocations. Does not establish correctness of dynamic references.
- Required acceptance: clean MySQL migration/seed on disposable DB, tenant/guard permission tests, all admin/vendor navigation and dashboard pages, checkout and coupon/stock locking under concurrent requests, guest/customer checkout, cancellation, exchange recovery, Razorpay sandbox failure/capture/refund/recovery cases, SMTP retry/deduplication, dependency/security audits, native hosting TLS/cron, and verified backup restore. Keep live payments and public exchanges disabled until accepted.
- Advanced finance, automatic refunds for late captures, complete exchange dispute handling, courier integrations, general returns, and other documented deferred tasks are not implemented by this patch. Do not treat existing deployment documentation as certification.
