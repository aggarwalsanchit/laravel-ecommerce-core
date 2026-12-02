# Stabilization status
Fixed in this patch: mixed Blade PHP directives and header guard/avatar, missing payout and sales views and incorrect shop scoping, email result status, repeated website settings query, customer verification resend and signed link, environment example and ignore rules.
Still pending: six placeholder routes (messaging, product refresh, staff invitations, shop settings GET/PUT, product reports), activity history, persistent cart, cancellations/returns, partial refund fulfillment policy, abandoned gateway orders, notification retries/recovery/deduplication, dependency lock improvements, complete runtime/security tests. Ignore rules do not remove previously tracked or archived sensitive files.

## Stabilization 2
Replaced six active HTTP 503 placeholders with shop settings (description/contact/COD), shop product inventory report, admin-to-owner inbox messages, staff password setup resend, and paginated admin product refresh JSON. Staff resend uses existing password reset broker, not a separate invitation lifecycle. Product report is inventory/catalog only. Runtime tests outstanding. Activity history placeholders, partial-refund fulfillment policy, dependency locking, deferred payments and notification reliability remain open. Do not change fulfillment policy without item-level refund rules.

## Stabilization 3
Added permission-scoped recent request activity to admin and vendor staff details. Kept conservative fully-paid fulfillment requirement: partially refunded orders remain blocked pending item-level refund allocation. Added unit policy tests, not executed. Composer constraint and npm lock remain pending until dependency resolution can be validated. Full authorization and runtime tests remain pending.

## Vendor shop settings
Expanded existing settings route and added sidebar link, branding and public shop integration. PHP syntax checked; migration, Blade compilation, browser and authorization tests remain pending.

## Guest checkout
Guest checkout uses nullable user IDs, private 256-bit recovery codes stored as hashes, and the existing order/payment transaction. Run migration. Guest coupons, email confirmation, account linking and separate billing addresses are deferred. Test COD, Razorpay, duplicate submissions, recovery and cross-account denial before production. Do not log recovery codes or checkout request bodies.

## Phase 1 stabilization — latest resources.zip
- Corrected 12 missing layout references and standardized existing table classes. Marketplace legacy discount and attribute analytics views still reference admin routes; no vendor routes were added or permissions broadened.
- Guest order navigation and reorder visibility corrected; guest detail relations eager loaded.
- Checkout preview redirects invalid carts to cart with validation messages.
- Cart merge preserves overflow items instead of silently dropping them; existing add limit retained. Stock is revalidated by cart and checkout, not silently clamped.
- Guest session cart owner isolation improved.
- Added local audit/cache ignore rules. Existing sensitive files must be excluded manually from shared archives.
- Pending: concurrent guest requests, city form audit (customer addresses already use manual city), guest recovery email, route and permission runtime tests, full visual review.


### Stabilization Part 2 — rate-limit isolation
Route-specific, panel-prefixed throttle keys preserve existing limits. Duplicate frontend password reset throttles consolidated to the stricter 5/minute. Existing controller login limits retained. GET website settings already has no explicit throttle; investigate actual request and middleware if 429 persists. Runtime tests, legacy vendor routes and manual city forms remain pending.


### Phase 1 stabilization part 3
- Existing shop coupon routes now explicitly enforce view/create/edit permissions in addition to controller shop scoping and verified-shop middleware. No platform discount access granted.
- Nine unreferenced legacy marketplace templates retained but guarded against rendering; future vendor analytics and targeted discounts require dedicated shop-scoped implementations.
- Shop coupon table and sidebar icon/active states corrected. Existing city text inputs retained; profile city validation and admin/profile country-state consistency improved. No city seed required.
- Runtime authorization, Blade compilation and browser checks remain pending.


### Phase 1 cancellation update
Full unshipped cancellation uses locked order/payment and existing inventory/coupon ledger. Paid Razorpay cancellation retains payment status; super admin must separately process refund. Started but uncaptured gateway orders are blocked pending reconciliation. No schema changes. Test COD, guest/customer ownership, vendor isolation, duplicate requests, variants, coupons, expiry and paid refunds before deployment. Guest cancellation email, automatic refund initiation, late capture recovery and settlement adjustments remain pending.


## Basic shipping Phase 1
Run php artisan migrate before using checkout. Existing shops default to free shipping. Threshold uses merchandise subtotal before discounts. Shipping is credited to seller snapshot without commission; payment total includes shipping. Admin settings at /admin/shipping-settings (super_admin); vendor settings on existing shop settings page. Manual tracking is independent of fulfillment status. Test COD, Razorpay, cancellation/refunds, multi-shop totals and authorization locally. Courier APIs, zones, tax, partial shipments and live tracking remain pending.


## Exchange Part 1
Cash returns deferred to Phase 2. Exchange request foundation only; disabled by default per shop. Full paid delivered order lines, same shop, equal or higher net merchandise credit, one request per line. No reservation, payment, approval or fulfillment yet. Product eligibility column exists but management UI pending. COD must have recorded paid status and amount. Taxed/refunded orders excluded. Run php artisan migrate; test authorization and pricing before enabling.


## Exchange Part 2
Management review, receipt and inspection records, product eligibility and actor history added. Run migrate after Part 1. Keep exchanges disabled in public use until Part 3/4; no stock movements, payment, fulfillment or notifications yet. Approval rechecks current eligibility and quote, including the current exchange window. Rejected requests cannot be resubmitted under the existing unique constraint. Runtime and tenant isolation tests pending. Returns for refund remain Phase 2.


### Exchange Part 3A — partial inventory foundation
Manual restoration of inspected resalable original stock, transaction and duplicate marker. Damaged stock is not restored. Keep exchanges disabled for live customers. Replacement reservation, linked orders, payment difference, commission and integration tests remain pending. Apply migration 2026_12_08_120000_add_exchange_stock_restored_at; rollback is intentionally blocked to preserve restoration markers.


## Exchange Part 3B
Equal-value linked replacement order foundation; zero new payment, stock deduction and original resalable restoration in one transaction when not previously restored. No billing snapshot or payment row for zero-value replacement. Review reports, order detail payment assumptions, external refunds, shipping and completion before enabling. Run php artisan migrate, optimize:clear, view:cache and app:audit-routes. Runtime tests pending. Higher-value exchanges remain blocked.


## Exchange Part 3C — additional payment foundation
- Staff selects COD or Razorpay with customer agreement; existing payment preferences and shop COD setting enforced. Linked replacement order charges only the difference, with commission snapshot on difference only. Existing order payment page and gateway reconciliation reused. Stock is deducted at order creation. No new migration or worker.
- Keep exchanges disabled publicly. Abandoned exchange payments are excluded from normal expiry because normal cancellation is blocked. Manual resolution, stock release, external refunds, customer payment method selection, exchange completion, reporting and full runtime testing remain pending. Do not use for live payments until tested.


## Exchange Part 4A — completion and tracking
Apply after Part 3C. No migration or new worker. Staff can complete an inspected exchange only when the linked replacement is delivered, fully paid and not refunded; the server locks and checks the order and records history. Existing replacement tracking is shown to staff and customers. Test equal-value, COD and Razorpay, unpaid delivery rejection, repeated completion and tenant isolation. Keep public exchanges disabled: abandoned payment/stock recovery, exchange-specific notifications and analytics, runtime tests remain pending. Returns/refunds management remains Phase 2.


## Exchange Part 4B — recovery foundation
Unstarted Razorpay exchange payments older than 24 hours can expire via the existing `php artisan payments:maintain-razorpay --expire` command. Replacement stock is restored using the existing ledger, atomically with cancellation. The original exchange credit and cancelled replacement link are retained for support resolution; retry/reissue, started-payment recovery, exchange notifications and reporting corrections remain pending. Keep public exchanges disabled. PHP lint only; runtime tests required. No migration or new worker.


## Exchange Part 4C — notification foundation
Registered customer and active shop owner receive deduplicated database alerts for exchange transitions and unstarted payment expiry, respecting Other business alerts preferences. Existing optional realtime refresh is reused. No guest email or admin-specific alerts added. Reissue, started payment recovery, exchange financial reporting and runtime tests remain pending. Keep public exchanges disabled. No new migration or worker.


## Exchange reporting stabilization
Dashboard separates purchase and replacement order counts; recorded net payments already exclude exchange credit and include actual additional payments. Exchange net payments are a subset, not additional to the total. No migration or worker changes. Apply after Part 4C; run optimize:clear, view:cache and app:audit-routes. Pending: expired replacement reissue, started payment recovery, other report audits, guest/admin alerts and runtime tests. Keep public exchanges disabled.


### Exchange reissue update
Staff can reissue only unstarted expired Razorpay replacements; old order links are archived, and original credit and quote retained. Run php artisan migrate before using. Started payments, price changes, unavailable stock, repeated notification delivery and runtime tests remain unresolved. Keep public exchanges disabled.


## Update 5A — Reviews
Existing review flow extended: paid delivered non-refunded purchase eligibility, approved rating distribution, own review editing, submission throttle and super-admin filters. No migration or new workers. Test paid/unpaid/refunded purchases, review edits hiding prior approval, moderation and rating totals. Guest reviews, vendor replies, review images, historical duplicate cleanup and runtime testing remain pending. Existing exchange limitations remain open.


## Update 5B — Product questions
Existing question/answer tables reused. Registered active customers submit moderated questions; verified vendors answer own-shop questions; admins approve or hide. Answer edits hide content until reapproved. No migration or new worker. Notifications, answer revision history, guest questions and runtime tests remain pending. Run optimize:clear, view:cache and app:audit-routes; test cross-shop access and moderation.


### Update 5C — Product comparison
Session-based comparison (maximum four visible products), approved ratings, approved attributes, variant selection and existing cart validation. No migration or worker required. Run optimize:clear, view:cache and app:audit-routes. Runtime tests pending: guest/customer add/remove/clear, fifth product rejection, hidden products, cross-shop comparison, variant cart and specification rendering. Comparison analytics and account persistence deferred.


## Update 5D — Engagement analytics
Comparison add events, current review/question totals, top compared products and batched approved rating summaries on storefront cards. No migration or new worker. Review/question alerts and runtime tests remain pending. Existing engagement permissions retained. Run optimize:clear, view:cache and app:audit-routes; test both panels and cross-shop isolation.


## Update 6A — CMS foundation
Super-admin plain-text page CRUD, draft/publication, slug and SEO description. Run php artisan migrate, optimize:clear, view:cache and app:audit-routes. Test draft 404, guest published page, vendor/admin denial, escaped HTML, duplicate slug and deletion. No new workers or env settings. Default policy content, contact form, FAQ, footer navigation, rich text, revisions and runtime tests remain pending. Existing exchange restrictions remain unchanged.

### Phase 1 Update 6B — Default CMS pages
Run `php artisan migrate` then `php artisan db:seed --class=CmsPageSeeder`. Existing slugs are preserved; deleted defaults can be recreated. About and Contact are published by default; Privacy and Terms are draft review outlines, not finished legal policies. Contact and About read existing website settings at render time. Contact enquiries and footer navigation remain pending for 6D. No new workers or payment changes. Verify migration, seeder rerun, public pages and draft 404 locally before deployment.


## Update 6C — Marketplace policy drafts
Six additional CMS defaults: shipping, cancellation, exchange, return/refund, seller and commission/subscription. Run `php artisan db:seed --class=CmsPageSeeder` after the CMS migration; existing slugs and content are preserved. All new policies are unpublished review outlines. Public policy pages link to published Contact Us and refer customers to live checkout/order eligibility rather than hardcoding shop fees or exchange windows. No changes to transaction services or new workers. Review legal obligations and actual operational readiness before publication; general returns/refunds remain Phase 2, and existing payment refund capabilities are unchanged. Test seeder reruns, draft 404, publication and contact links locally. Runtime tests pending.


## Phase 1 Update 6D
Run php artisan migrate before opening storefront. FAQ categories and questions are editable and draft by default; published CMS pages appear automatically in footer. Contact enquiries are stored for super-admin review; no email delivery or automated reply. Basic honeypot and rate limiting only. Define enquiry retention/deletion and privacy procedures before production. Runtime, migration and Blade tests pending.


## Update 7A — Homepage banners
Admin-only banner CRUD, responsive WebP uploads, local CTA paths, active/scheduled display (first five, ordered), fallback hero. Run `php artisan migrate` and ensure `php artisan storage:link` and GD WebP support. Test image upload/replacement/deletion, scheduling in app timezone, mobile rendering and authorization. Runtime pending; featured sections and carousel deferred. No payment or notification changes.


## Update 7B — Homepage featured items
Manual featured selections for products, categories, brands and verified shops; run `php artisan migrate` before opening homepage. Existing product ordering and subscription services unchanged; subscription priority integration, section controls and runtime tests pending. Up to 24 selected positions per type, stale selections can be removed in admin.


### Update 7C — Homepage sections
Run `php artisan migrate` before opening the homepage. Super admin configures `/admin/homepage-sections`. Existing defaults retained; optional bestsellers and subscription collections disabled by default. Discounted collection intentionally empty pending checkout price consistency. Banner heading not used in individual banner content. PHP lint only; runtime, query and Blade tests pending.


## Update 7D — Homepage integration
Featured selection now filters eligible records before applying the section limit. Section limits are clamped; disabled sections and the reserved discounted section avoid product queries. Banner images after the first and product card images use lazy loading. Discounted collections remain deferred: checkout uses base/variant and tier prices, not scheduled compare prices. No migration or worker changes. Runtime, query profiling and browser testing remain pending.


## Phase 1 Update 8A — storefront branding
Existing website settings now supply the homepage fallback hero name/tagline, homepage SEO title, other storefront page title suffix, logo alt fallback and footer name. No schema, payment, currency or permission changes. Apply after 7D; clear views and test homepage, CMS, product, shop and account titles, with and without configured branding. Blade/runtime verification pending. Media limits, shop integration and broader settings security remain pending.


### Phase 1 Update 8B — Shop storefront information
Shared public shop purchase information on shop and product pages uses existing shipping fee, free threshold, COD preference, store type and exchange settings. No new migration or permission changes. Requires prior shipping/exchange migrations. Checkout and exchange eligibility remain authoritative. Verify enabled/disabled exchange, eligible/ineligible product, free/paid shipping, threshold and COD display; runtime and Blade compilation pending. Public contact and SEO fields retained.


## Update 8C — Media ceilings
Run `php artisan migrate` before using updated controllers. Global upload ceiling (default 10 MB), WebP quality ceiling (85), and output dimension ceiling (4096) are configurable in Website Settings. Existing smaller per-field limits remain. PHP request size still applies to total multipart payload. Branding raw storage is unchanged; compression ceilings apply only to compression service callers. Other uploads (category, brand, avatars, documents) and client-side limits are not migrated. Runtime and image tests pending.


## Update 8D — settings consistency
Shared request-local website settings lookup with deterministic first row and invalidation on model save/delete; admin category and brand upload validation now respects existing global ceilings. No persistent cache introduced. Existing authorization unchanged. Browser validation, orphan image cleanup, avatar/document limits and runtime tests remain pending. Apply after 8C; optimize:clear, view:cache, app:audit-routes. No new migration.


### Phase 1 — SEO 9A
Shared storefront canonical and robots metadata; paginated catalog/shop/home URLs retain page number, filtered catalog and private pages are noindex. Existing product/shop social tags retained. CMS description fallback added. No migration. Run optimize:clear, view:cache and app:audit-routes; verify rendered head, APP_URL, trusted host/proxy configuration, pagination and private routes. Runtime tests pending. Category/brand dedicated SEO landing pages, social metadata, structured data and sitemap remain pending. Robots directives are not access control.


### Phase 1 — SEO 9B
Centralized Open Graph and X card metadata on canonical public pages; product OG image uses existing products/og filename, falls back to product image, then global logo. Shop banner/logo and CMS description integrated. Product card uses selected image alt text with name fallback. Existing sharing actions unchanged. No migration. Verify rendered tags, public HTTPS image URLs, social crawler access and actual previews; runtime/Blade tests pending. Dedicated category/brand pages and structured data/sitemap remain pending.

### Update 9C — Structured data
Added canonical-public-page JSON-LD for marketplace organization, website, products, approved rating aggregates, seller and breadcrumbs. Single INR offers only for non-variant products without applicable quantity-one tier pricing. No fabricated reviews or shipping promises. Runtime and rich result validation pending; verify rendered JSON, public HTTPS URLs and checkout price/stock consistency before deployment. No migration or new worker.


## Update 9D — Sitemap and robots
Public sitemap index and 1,000-URL collections use current storefront visibility, verified shops and published CMS pages. Set APP_URL to the actual HTTPS public origin (no trailing path). Remove the old public/robots.txt so Laravel serves the dynamic route; verify web server rewrites. Run php artisan optimize:clear and php artisan app:audit-routes. Check XML, unpublished exclusions and robots response, then submit /sitemap.xml in Google Search Console. No persistent cache; count/offset queries may need optimization at large scale. Concurrent catalog changes may shift page boundaries. Runtime and crawler validation pending. Robots directives are not access control.

## Update 10A — abandoned payment review
Run `php artisan payments:review-abandoned --hours=24` for a read-only local report, or add `--sync` to reconcile known gateway orders using configured Razorpay credentials. Gateway order identity, INR and amount are checked before capture reconciliation; locked local reference and amount are rechecked before marking paid. Multiple captured records returned by the gateway require manual review. Existing hourly maintenance and unstarted expiry are unchanged. Gateway-started pending orders are never automatically cancelled by this update; late captures, lost gateway references, incomplete remote payment lists and ambiguous outcomes require manual investigation. No migration. Test in Razorpay test mode; PHP lint only, runtime and concurrency tests pending.


### Phase 1 — 10B payment consistency
Retry retains the same gateway order; signed payment.failed events log attempt identifiers without cancelling orders or restoring stock. Captured conflicts log for manual review; no automatic refunds. Enable payment.failed in Razorpay webhook settings. Test failed attempt followed by capture, repeated capture after refund, cancelled-order capture, and checkout dismissal in test mode. PHP lint only; runtime and gateway tests pending.


## Phase 1 — 10C guest email
Optional guest transactional notices use existing outbox; enable ORDER_NOTIFICATION_EMAIL_ENABLED=true and GUEST_ORDER_EMAIL_ENABLED=true only after SMTP and consent/privacy review. Run php artisan notifications:deliver-emails manually locally. No recovery secret, order reference, amount or address is emailed to unverified addresses. Deterministic per-order/event delivery ID prevents duplicate enqueue while row retained; SMTP exactly-once not guaranteed. Existing failed/stuck delivery recovery remains 10D. No historical backfill. Runtime tests pending.


## Phase 1 — 10D notification reliability
Existing outbox: four attempts per retry cycle, explicit temporary SMTP rejection retries after 60/300/900 seconds, atomic claim with attempt guard, manual password-confirmed retry resets cycle after provider review. Ambiguous failures and stale sending records require investigation; never reset while a sender may still be active. No automatic deletion or exactly-once SMTP guarantee. Guest deterministic keys retained; registered/business event deduplication and retention remain pending. No migration or new worker. Run `php artisan notifications:deliver-emails` manually in development; existing every-minute scheduler in production. Runtime and SMTP integration tests pending.


## Phase 1 — 10E integration review
- Order email outbox now uses deterministic keys per order, shop, recipient and event/status. Existing business alert calls retain random IDs. Guest keys unchanged. Deduplication lasts while records are retained; pre-update random IDs are not backfilled. Repeated transitions to the same status intentionally share one email. In-app notifications are unchanged.
- Signed malformed webhook JSON or non-string event returns HTTP 400. Existing signature, payment and subscription paths retained.
- Existing scheduler: hourly payment maintenance and subscription reconciliation; every-minute email delivery. Local manual commands remain sufficient. No new migration or worker.
- Before production test duplicate capture, failed then successful attempt, late capture, refund replay, guest ownership, rollback, duplicate email enqueue, SMTP temporary failure and ambiguous delivery. Run `php artisan schedule:list`, `php artisan app:audit-routes`, `php artisan test` with an isolated test database. Runtime not verified.
- Remaining: business event deduplication, outbox retention policy, interrupted-send manual resolution, gateway-started abandoned cancellation and late capture resolution; advanced vendor routing, wallets, payouts and settlements in Phase 2.


## Phase 1 — 11A: targeted authorization review

Inactive admin/vendor sessions and rejected vendor login sessions are invalidated (not merely regenerated). Vendor product child image, variant and tier lookups are scoped to the authorized product before retrieval. Existing pending/rejected owner onboarding, separate panel cookies, roles and permissions are retained. No schema or environment changes. Static review only; runtime tests remain required.

Regression checks: use two verified shops and separate staff accounts; attempt cross-shop product edits, image/variant/tier IDs, orders, inventory adjustments, coupons, staff, gateway settings and notification IDs. Confirm foreign records remain unchanged; verify owner onboarding, inactive/suspended session invalidation, independent admin/vendor login and logout, and permission denial. Test guest recovery and customer order ownership separately. Do not use real customer data or live payments.


## Update 11B — Input security
Targeted hardening: prevent client-selected attribute image extensions, randomize names, check storage writes, bound attribute and avatar dimensions, suppress selected raw exception responses, exclude recovery codes and payment signatures from validation flash, extend private no-store responses. Old replaced attribute images are retained for later orphan cleanup. Existing CSRF exception remains Razorpay webhook only. No schema changes. Test invalid image extensions, oversized dimensions, invalid recovery codes, admin/vendor catalog errors and private response headers locally. Full XSS/SQL injection/mass assignment/path traversal review and runtime tests remain pending. Production: APP_DEBUG=false; public webroot only; prohibit script execution in uploaded storage at web server; HTTPS.


## Update 11C — Transaction integrity
Targeted service hardening: inventory deduction checks locked order shop and pending state; cancellation and exchange restoration reject negative existing stock and signed integer overflow; cancellation checks coupon tenant; coupon redemption requires a transaction, locks discount and order, verifies customer/shop/discount/amount and rechecks usage limits. Existing checkout idempotency, payment reconciliation, refund and commission logic retained. No schema change. Static review only; vendor dependencies absent. Run local tests for concurrent checkout of last unit, coupon final use, cancellation twice, exchange restoration twice, rollback on invalid ledger, guest and registered checkout, and Razorpay test-mode capture/refund. Check actual MySQL data and lock behavior before production. No automatic repair of historical inconsistencies.


## Update 11D — Application consistency
Reconstructed available source through 11C; 360 PHP files in app/config/database/routes/bootstrap (excluding bootstrap/cache) passed PHP 8.4 syntax lint; 247 Blade files and 97 migration directory entries inspected/countable. Literal view reference scan found four missing legacy view references: Admin AttributeValueController index, VendorAttributeValueController index, VendorManagementController index/show. The latter two controller files declare Admin namespaces despite Vendor paths. No direct route registration for these legacy actions was found; retain and do not expose them pending review. Fixed active admin attribute value AJAX field contract, per-input debounce, and unsafe dynamic HTML insertion (reload escaped Blade after creation). Partial updates validate supplied fields; default selection clears other defaults within a parent-locked transaction. Existing create-default behavior is unchanged; test default creation separately. Route audit now excludes duplicate-name entries from valid count. CMS seeder is registered after permissions/roles; city import remains disabled. Country/state seeder truncates tables: fresh local database only, never run full seed on production. No migration changes. Static scan cannot establish dynamic route names, model relationships, database compatibility, Blade compilation or cache behavior. Composer vendor directory absent; run artisan app:audit-routes, route:cache, view:cache, migrate:status and local regression tests. Clear caches after local checks.

## Update 11E — regression test package

Added 12 targeted contract tests in tests/Feature/MarketplaceRegressionTest.php and REGRESSION_TESTING.md. Syntax checked only; PHPUnit execution and full MySQL, browser, payment and SMTP integration remain pending. No application behavior or schema changed. See release gates in REGRESSION_TESTING.md before deployment.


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


## Phase 1 usability update
Orders menus and detail/list styling, local demo seeder, opt-in native SQL backup added. See PHASE1_USABILITY_UPDATE.md and BLADE_DESIGN_REVIEW.md. Runtime, browser, backup restore and checkout acceptance remain pending. Previous unresolved items remain unchanged.


## Phase 1 loader and final stabilization update

Phase 1 loader/catalog update: repaired 324 excess literal closing div tags across 16 backend views, fixed AJAX response mismatch, wrong vendor product action paths, stock filters, sort allowlist, per-page product analytics aggregation, missing vendor low-stock export, CSRF meta and selected JS escaping. Runtime acceptance remains open. Legacy vendor AttributeValue/VendorManagement controller methods are unregistered and left untouched; do not expose them without a tenant/security review.


## Panel UI and dashboard stabilization (latest source: `.env.zip`)
- Shared management overlay now uses a 90% dark background and standalone white CSS spinner. The incoming loader starts before the sidebar is parsed and waits for DOM and Tabler font readiness (12-second fail-safe); navigation shows immediately and back/forward-cache restoration clears it. AJAX remains non-blocking with request accounting and timeout. Downloads and automatic notification GET polling are excluded.
- Preload the exact local Tabler WOFF2 URL; keep normal Laravel navigation and existing theme styles; no SPA or new dependency. Local bundled jQuery and local SweetAlert replace duplicate external scripts. Stable asset URLs allow browser caching; a full HTML navigation still occurs. Loader CSS/JS version query updated to v=2.
- Added missing Products-style headers on 23 pages; all 174 direct management layout pages have a heading. Corrected 196 literal unsupported Tabler icon occurrences in 87 Blade files; 32 plain hover listing tables standardized; backend Bootstrap pagination; specialized detail tables intentionally retained. Removed rendered sample-only Boron links pointing to absent static HTML; kept actual application links. Corrected shared header/guard routing, flag paths, default avatar and stale authentication logo paths.
- Both dashboards use live database metrics, recent tables, order/payment status, 30-day order-created and net-recorded-payment graphs; vendor data is scoped to its shop and only available to verified shops with module permissions. Admin metrics honor relevant permissions; customer data only for super admin. Net payments are not profits, cash-flow timing, or withdrawable funds. Replacement credit is not counted as a new purchase.
- Verification: 369 PHP syntax passes, Node syntax passes, 6 isolated loader tests pass, static literal asset/icon/include checks pass. No installed Laravel vendor directory/live DB/browser integration; runtime testing remains pending. Three legacy unused controller view references and their namespace/schema inconsistencies remain documented; no financial recovery logic changed.
- Install: extract into project root; `php artisan optimize:clear`, `php artisan app:audit-routes`, `php artisan view:cache`, `php artisan optimize:clear`, `php artisan test`; optionally `node --test tests/Browser/panel-loader.test.cjs`. No migration, reseed, new dependencies, build, or env change for this patch. Hard refresh once (Ctrl+F5).
