# Phase 1 final stabilization — December 11, 2026

## Installation
The ZIP is cumulative with the previous December 11 stock/PIN layout patch. Back up the project and database, extract over the Laravel project root, replace matching files. Do not copy the example environment file over your real `.env`. Do not reset or seed a production database.

Add or update these values in the actual `.env` (retain all other values):

```dotenv
PHASE2_VENDOR_PHONE_OTP=false
VENDOR_PHONE_OTP_ENABLED=false
VENDOR_PHONE_OTP_REQUIRED=false
NOTIFICATION_EMAIL_BATCH_LIMIT=15
NOTIFICATION_EMAIL_INTERVAL_MS=1500
STOREFRONT_ASSET_VERSION=20261211-phase1-polish
```

```shell
php artisan optimize:clear
php artisan migrate:status
php artisan migrate
php artisan app:audit-routes
php artisan view:cache
php artisan app:check-phase1
php artisan app:check-database
php artisan notifications:audit-delivery
php artisan payments:maintain-razorpay --inspect
php artisan schedule:list
```

Run `node --test tests/Browser/delivery-estimate.test.cjs`. After confirming PHPUnit uses an isolated test database, run `php artisan test`. Use Ctrl+F5. Restart long-running queue workers and scheduler processes as appropriate. Do not run live payment mutations until staging acceptance.

## Implemented
- Cumulative storefront fixes: whole-product stock alert only, collapsed subscription, rounded PIN checker, payment labels. See previous review for behavior.
- Firebase disabled even when old enabled/required flags are still true, unless the new Phase 2 opt-in is explicitly true. Existing phone integration preserved; changing phone invalidates stale verification even while feature is off. No mobile ownership claim from email verification. Existing vendor email mechanism is a signed verification link (not a numeric OTP); new pending shop approvals now require verified owner email. Previously approved shops are not revoked.
- Map migration tolerates partially installed columns/table. Separate forward-only repair handles a migration that is recorded but missing schema. Health command checks columns and table. Repair rollback intentionally preserves original fields. Actual database application remains unverified.
- Checkout attempts Blade directives separated to reduce parser ambiguity. Confirm empty/nonempty and each status filter via real rendering.
- Two unused legacy vendor controller files retired as inert PHP stubs (wrong namespaces, missing views, one duplicate admin controller class); active admin/vendor controllers retained. No manual file deletion necessary. Restore originals from backup if custom external code depended on them.
- Delivery & Returns tab in admin Website Settings: actual editable delivery and return text plus separate show/hide switches for each summary, PIN checker and configured payment labels. Existing configured payment availability and shop preferences govern labels; no live gateway enablement. Migration clears only the exact known Ochaka sample strings, preserving other text. No delivery day or return promise assumed. Admin must enter real policies. Controls affect the product details and modal; checkout delivery rules remain separate, as do international shipping eligibility and actual return operations. No new international shipping or return engine added.
- Notification outbox: configurable batch size and minimum interval, recognizes explicit 550 rate-limit text as retryable in addition to temporary SMTP replies, backs off 1/5/15 minutes and stops current batch on temporary rejection. Existing claim and event-key deduplication retained; uncertain sends never blindly reclaimed. This is outbox pacing, not a global SMTP quota across OTPs, newsletter, stock-alert jobs and other processes. Email verification/password links retain direct send behavior. No new admin retry UI; use audit command and review failed/ambiguous deliveries with provider records before any retry. Existing delivery status table is retained. Check real inbox delivery.
- Razorpay maintenance: read-only `--inspect` (local counts only); logs internal payment ID, category, exception class and HTTP status/code on per-payment failures. Keeps nonzero exit when failures occur; no bypass of verification, no automatic refund, no forced success. Original logs only had scheduler exit 1, so exact provider/data cause cannot be established offline. On isolated staging with matching test keys, run `php artisan payments:maintain-razorpay --expire --limit=5 -v` and inspect warnings/logs. That command mutates qualifying records. Investigate failed records and reconcile with original gateway account before production. Do not delete payment references or retry a debited customer's payment blindly.

## Validation performed
- 547 PHP files linted with PHP 8.4.24; no syntax errors. Does not establish PHP 8.5/Laravel runtime compatibility.
- 5 delivery-check Node tests passed.
- Isolated config checks passed: old Firebase flags do not enable Phase 1, explicit Phase 2 opt-in permits configured feature.
- Literal view-reference scan found no missing complete static names; three dynamic concatenated prefixes are not missing literal views. Two retired files contained previous three missing references.
- No Composer vendor directory, PDO DB driver or complete PHP runtime extensions in environment. No Laravel boot, Blade compilation, actual DB migration, PHPUnit, browser, Firebase, SMTP or Razorpay integration test completed.

## Release acceptance checklist (pending until run locally/staging)
1. Migrations: backup/restore, migrate, inspect columns, save admin website settings, confirm old custom settings preserved.
2. Admin: permissions, lock screen, user/vendor/product/document approval, filters, bulk actions, checkout attempts, notifications, inventory and analytics; verify responsive layouts.
3. Vendor: sign up, verify signed email, confirm no Firebase scripts/UI, PAN/GST/bank/address checks, doc verification, approve, edit profile and products, ensure two-shop access isolation.
4. Storefront: home, search, filters, back navigation, product details/quick view, stock alerts, PIN, display toggles, cart/wishlist/compare, account and guest checkout, 360/768/desktop layout.
5. Payments: COD, Razorpay test success/failure/cancel/duplicate webhook, prepaid order creation, inventory restoration, reconciliation, expiry, payment totals and commission; no live financial release until supported.
6. Email: verification, password reset, order/PDF, alerts, delivery retries, actual inbox, scheduler and queue; review rate limits and failed/uncertain messages.
7. Deployment: HTTPS, APP_DEBUG=false, secure public root, storage, backup/restore, production MySQL concurrency, no secrets/demo data, release guards. Existing portfolio/demo-only restrictions intentionally preserved. Live payouts/refunds/disputes are not certified.

Phase 1 code stabilization is delivered; release acceptance remains pending. Firebase and other Phase 2 features are deferred. No claim of full production readiness.
