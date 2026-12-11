# Phase 1 — Update 6: Security & performance hardening

Base: original resources(2).zip with cumulative Update 5 applied. The working baseline was byte-for-byte checked against all 217 entries in the Update 5 cumulative archive. Install the incremental ZIP only after Update 5, or install the cumulative ZIP on the original latest project. Both preserve existing .env, uploaded files and database data. Back up source and database and stop workers before applying migrations. Stripe, PayPal and new refund functionality remain Phase 2; existing refund functionality is retained. Live payment gates have not been relaxed.

## What changed

- Brand, color, size, category, attribute and attribute-group catalog bulk actions now validate list-shaped unique positive IDs, limit batches to 100, and enforce the action-specific edit/delete permission. This closes identified bulk-delete permission gaps, including for brand/color/size. Invalid sort directions fall back to asc; attribute and attribute-group sort columns are allowlisted. Attribute-group count sorting now uses a real SQL count alias. Attribute list usage/view figures retain the legacy today's first-row definition, now deterministic, rather than claiming full per-attribute totals; use the expanded engagement reports for complete activity.
- Admin attribute-value image uploads now use the existing JPEG/PNG/WebP re-encoding pipeline instead of writing original uploaded bytes to public storage. GIF is no longer accepted in these two fields. The old image is retained on replace/remove to avoid broken references if the database update fails; orphan cleanup remains an operational task. Existing image size/dimension limits and media settings still apply. This is not an audit of every document upload path.
- Brand export requires view_brands permission; CSV text cells are escaped against spreadsheet formula injection and export is streamed in chunks of 200 in ID order. Brand list uses SQL product count, sums and average, avoiding full product/analytics relation hydration. Brand accessors respect preselected aggregate values. Attribute/group lists use SQL subqueries/counts instead of repeated queries. Empty legacy attribute-value charts no longer fabricate random data. Those legacy chart controllers are not the active vendor analytics route.
- Dynamic web responses are private/no-store, including rendered error responses. Reset, verification, guest tracking and checkout links have no-referrer. Security headers include nosniff, SAMEORIGIN and disabled camera/microphone/geolocation. HSTS is emitted only when Laravel detects HTTPS in production; configure trusted reverse proxies correctly. Static files served directly by the web server retain their own caching policy. Strict CSP is not enforced because existing inline scripts/CDNs and Razorpay need a separate inventory and compatibility testing.
- Additional credential/verification fields excluded from Laravel automatic validation old-input flashing. Structured old/new activity log payloads redact recognized credential, OTP, token, secret, signature and bank/card-number field names, recursively. This does not rewrite historical logs, scrub arbitrary free text, or guarantee that every logging call is free of secrets. Review and rotate any previously exposed credentials.
- Vendor password reset endpoints are capped at 5 requests/minute by their existing route limiter. Prepaid status polling capped at 30/minute. Existing login throttles, signed email links and Razorpay webhook signature validation remain.
- Product edits/deletes/status changes in the active admin/vendor product controllers use a product row lock and refuse selected mutations while a checkout reservation exists. This is deliberately conservative and may block edits until reconciliation; never manually delete reservation rows to bypass financial review. Existing emergency shop suspension remains available. Prepaid initial stock locking uses the same cart-key order as final checkout while retaining the original cart order in payload for guest session matching; retry comparison canonicalizes keys but retains strict item equality. These changes reduce a known inconsistency but do not prove concurrent stock integrity. Other inventory writers and concurrent moderation require real MySQL tests.
- Product detail display pricing preloads tier prices once and selects applicable variant/base tier locally. Checkout pricing still independently reads the database. Dashboard product counters use one aggregate query instead of four, and shop status counts use one grouped query instead of three. Vendor sales date filters use indexed range conditions. No cross-shop dashboard cache or financial result cache added; avoid stale permissions and amounts.
- New query indexes cover orders by shop/customer + soft-delete/date, payments by currency/status/paid date, products by shop/deleted/status/approval, tier prices by product/variant/min quantity, and request audits by event type/date and panel/shop/actor. Migration skips indexes already covered by an existing leading column sequence; rollback drops only named Update 6 indexes. On a large database, schedule index DDL in a maintenance window and benchmark with EXPLAIN; no performance claims are measured here.
- New `app:check-security` configuration check and `audit:prune-reads` manual maintenance command. Pruning previews by default; explicitly executing removes only old successful/redirect ordinary read audit records in bounded batches, retaining write/security/error records. No automatic log deletion is enabled. Choose retention only after backups and reviewing applicable business/privacy rules.

## Install (Windows CMD)

```
cd /d H:\laravel\laravel-ecommerce-core
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan permission:cache-reset
php artisan view:clear
php artisan view:cache
php artisan app:audit-routes
php artisan app:check-security
php artisan app:check-phase1
php artisan test
composer audit --locked
```

No new dependency, new environment variable or reseed for Update 6. If installing cumulative without earlier updates, follow their Dompdf dependency and migration instructions. Do not run migrate:fresh. Verify the existing PHP 8.5 environment, PDO MySQL, GD and all required Composer extensions. Enable pdo_sqlite for isolated SQLite feature tests. Composer audit uses current advisory data and may report vulnerabilities; review and update compatible packages on staging before release. Do not ignore platform requirements.

Production settings to verify (not applied automatically): APP_ENV=production, APP_DEBUG=false, HTTPS APP_URL, SESSION_ENCRYPT=true, SESSION_HTTP_ONLY=true, SESSION_SECURE_COOKIE=true, SESSION_SAME_SITE=lax, SESSION_DRIVER=database or redis, CACHE_STORE=database or redis, QUEUE_CONNECTION=database or redis. Confirm proxy TLS handling and required database tables. Do not enable secure cookies on plain HTTP local development. Existing Razorpay test-only safeguards and production release gate remain. No real-money transfer release approval.

Optional audit maintenance:

```
php artisan audit:prune-reads --days=90
```

Only after approving retention and backing up the audit history:

```
php artisan audit:prune-reads --days=90 --limit=10000 --execute
```

## Verification performed

- 440 PHP files (app, bootstrap, config, database, routes and tests) parsed successfully with PHP 8.4.24.
- 12 standalone redaction, CSV safety and cart equivalence checks passed.
- Four additional Laravel feature tests added: private response headers, aggregate accessor behavior, display-tier price rule, reserved product mutation guard. Not executed here.
- This runtime lacks Composer, project vendor dependencies and PDO MySQL/SQLite drivers. Full Laravel tests, route audit, Blade compilation, migration execution, actual payment transactions and live dependency audit cannot run here. PHP lint is not proof of security or correct behavior.

## Staging acceptance and remaining gaps

1. Test admin edit-only account against bulk delete endpoints, delete-only account against allowed delete and rejected edit, and malformed/oversized IDs. Test each affected catalog type. Verify brand export permission and formula escaping.
2. Test vendor A against vendor B product, order, customer, payment, PDF, statements, request IDs, roles/staff and finance records; include pending, suspended and staff accounts. Existing scope checks were reviewed in selected controllers; full endpoint-by-endpoint authorization audit remains.
3. Verify anonymous and signed-in pages, guest checkout, reset/verification links, password reset throttling, Razorpay test checkout and signed webhook handling, separate sessions, session revocation after password change, and TLS/reverse proxy settings. Review CSRF exemptions and scan XSS including legacy inline JavaScript and rich content. Perform a full upload/download test including oversized, malformed, mismatched MIME and private documents. Strict CSP and malware scanning remain outstanding.
4. On real MySQL, run simultaneous checkout, cart modification, stock edit, reservation expiry, order callback/webhook replay and reconciliation tests. Verify both single/multi-shop test payment allocations. Run EXPLAIN on dashboard/product/order/report queries before and after indexes; test large catalogs, queues, audit growth and scheduler failures. No measured speedup or full load testing performed.
5. Run dependency audit and resolve vulnerabilities; verify lock file against installed packages, queue retry behavior, backups, security monitoring, log rotation, and all previous Update 1–5 acceptance tests. Update 7 remains deployment and final testing.

This is a targeted security/performance hardening patch, not a completed penetration test or full production security certification. Prior GST statutory invoicing, live payout, shared payment refunds/disputes and runtime blockers remain. Portfolio/demo use with test payments is the intended near-term deployment target.
