# Production deployment — cumulative checklist (Payment Part 5)

Status: development only. Do not enable real payments until payment, refunds, expiry, authorization and settlement tests pass. Subscription payments and payouts are not implemented yet. Apply earlier packages in order before Part 5. Keep this file in the project root and update it with each release.

## 1. Host and secrets
- Use a supported PHP version matching composer.json, MySQL, Composer, Node if building assets, GD with WebP, curl, openssl, mbstring, fileinfo, zip and required PDO extensions.
- Point the web server document root at public/ only. HTTPS required. Never expose .env, storage/app/private, logs or database backups. Make storage and bootstrap/cache writable by the application user, not world-writable.
- Back up database, uploaded files and APP_KEY securely before each release. Do not regenerate APP_KEY on an existing deployment.
- Configure DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL, mail credentials and session/cache settings for your host. Use least-privilege database credentials.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
RAZORPAY_ENABLED=true
RAZORPAY_KEY_ID=rzp_test_REPLACE
RAZORPAY_KEY_SECRET=REPLACE
RAZORPAY_WEBHOOK_SECRET=REPLACE
```
Use test credentials until approved for live operation. Never change gateway account or test/live credentials while existing payments need reconciliation. The current code uses one platform gateway. Disable new online checkout in admin settings rather than disabling the environment gateway if existing payments need servicing.

## 2. Release commands (project root)
```sh
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan optimize:clear
php artisan migrate --force
php artisan permission:cache-reset
php artisan storage:link
php artisan config:cache
php artisan view:cache
php artisan app:audit-routes
php artisan schedule:list
php artisan queue:restart
```
Run npm commands only when building frontend assets; if package-lock.json is absent, generate and commit it in development first. Run storage:link only if not already present; verify it points to public uploads only. Do not use migrate:fresh or seed demo users in production. On a brand-new database provision admin and roles securely; review seeders before running them. Never deploy default demo passwords. Use maintenance mode or a controlled release window for schema changes. Verify route audit and migrations on staging first.

## 3. Scheduler (required for hourly payment maintenance)
Linux cron, under the application user (replace paths):
```cron
* * * * * cd /var/www/marketplace && /usr/bin/php artisan schedule:run >> /var/log/marketplace-scheduler.log 2>&1
```
Ensure the log destination is writable and rotated. On a managed host use its cron/scheduled-job facility or one persistent scheduler service running `php artisan schedule:work`. Do not run both. For local Windows development use a separate CMD window with `php artisan schedule:work` if testing scheduling. Hourly task: `payments:maintain-razorpay --expire`. Review errors; gateway-referenced unpaid orders are not automatically cancelled. Use `php artisan payments:maintain-razorpay` for a manual reconciliation without expiry; `php artisan payments:reconcile-razorpay PAYMENT_ID` for one record.

## 4. Queue worker (prepare for notifications)
Database queue migration exists. No new queued notification module in this release. When queues are used, run a supervised persistent process, not a one-off shell command:
```sh
php artisan queue:work database --sleep=3 --tries=3 --timeout=60
```
Ensure database queue retry_after exceeds timeout. Configure Supervisor/systemd or a managed background worker to restart on failure and after deployment. Monitor `php artisan queue:failed`; investigate before retrying. Local worker is optional until queued jobs are used. A scheduler and queue worker are different processes.

## 5. Razorpay
Webhook: https://yourdomain.com/webhooks/razorpay. Use the same webhook secret as .env; enable payment.captured, refund.created, refund.processed, refund.failed. Configure automatic capture. Test webhook delivery over public HTTPS. Never log secrets, signatures or card data. Admin Payment Settings controls new checkout availability, not credentials. Test connection is read-only, not proof of payment success.

## 6. Release verification
- Check public site, admin and marketplace login isolation, tenant authorization, image upload and storage permissions.
- Test COD, successful and failed online payments, duplicate and invalid signatures, webhook retries, partial/full refunds, stock restoration and coupon restoration in staging.
- Verify scheduled maintenance executes and review logs. Reconcile unresolved payment records. Confirm backups can be restored.
- Monitor HTTP errors, disk usage, database backups, scheduler and queue failures, payment/refund discrepancies. Restrict admin access, rotate secrets safely and use HTTPS.
- Run composer audit and review dependencies. Full runtime and security testing are still outstanding; this is not a production readiness certification.

## Vendor subscription payments (Part 6)
Run `php artisan migrate --force` during deployment. Existing Razorpay credentials and payment.captured webhook are reused. Test monthly/yearly purchases, duplicate callbacks, cross-shop access and renewal dates. Renewals are manual prepaid purchases, not recurring mandates. Do not enable live subscription sales until refund/revocation and uncertain gateway-order recovery are implemented. Do not refund subscriptions outside the application without manually reviewing entitlement dates. No new worker is required for this patch.

## Part 7: prepaid subscription reconciliation

The existing Laravel scheduler now also runs `payments:reconcile-subscriptions` hourly. No additional worker or cron entry is needed. Verify with `php artisan schedule:list`. Run `php artisan payments:reconcile-subscriptions` manually, or append a local subscription ID to inspect one record. Monitor scheduler failures and application warnings. Refunds are flagged for manual entitlement review; do not assume refunding a subscription revokes its benefits. Keep subscription payments in Test Mode until refund handling and recurring mandate support are complete. This update does not create recurring mandates or initiate charges. No migration or new environment variable is required.

## Part 8: experimental recurring mandates
Run `php artisan migrate --force`. Enable `subscription.charged` webhook on the existing endpoint. Recurring subscriptions must be enabled on the Razorpay test account. No new worker or environment variable. Test invoice linkage, charge payload period, duplicate events, failed renewals and cancellation at cycle end. Monthly mandates are limited to 12 charges and yearly to 5. Keep in Test Mode: uncertain creation, reopening authorization, terminal mandate replacement, recurring refunds and missed charge reconciliation require manual review and further implementation. Never delete a mandate to retry without checking the gateway. No automatic entitlement extension on authentication alone.

## Part 9: recurring mandate status synchronization
The existing scheduler runs `payments:sync-recurring` hourly. Enable subscription.authenticated, subscription.activated, subscription.pending, subscription.halted, subscription.cancelled and subscription.completed on the existing signed webhook endpoint in addition to subscription.charged. Run `php artisan payments:sync-recurring` or append a local mandate ID for manual checks. No new migration, worker or credentials. Status synchronization does not grant entitlement or recover missed charges. Terminal mandates remain blocked from replacement pending safe historical migration. Investigate mandates with no gateway ID manually; never delete them to retry. Keep Test Mode enabled. Verify cancellation preserves paid entitlement and failed renewal does not extend it.

## Part 10: subscription refund synchronization
Run `php artisan migrate --force`. Existing scheduler runs `payments:sync-subscription-refunds` hourly for current and future active paid periods. Run `php artisan payments:sync-subscription-refunds ID` after issuing a refund in the Razorpay dashboard, including historical subscriptions. Only verified processed full refunds revoke the corresponding entitlement; partial refunds retain it. Other paid periods are not shifted. Refunds do not cancel recurring mandates: cancel future charges separately when required. No new credentials or worker. Test partial, full, pending and duplicate refunds in Test Mode. Admin refund initiation UI and immediate refund webhooks for subscriptions are not included. Keep live payments disabled pending runtime verification.

## Part 11: vendor gateway registration (test only)
Run `php artisan migrate --force`. Vendor owners can submit test keys; super admins review them. Checkout, webhooks, refunds and reconciliation remain platform-managed. Do not enable direct vendor routing until immutable per-payment account references, account-specific webhook verification and refund routing are implemented. Preserve APP_KEY securely, including encrypted database backups; losing it prevents credential decryption. Disable request-body logging and debug tooling in production. No new worker, cron, webhook or environment variable. Test cross-shop access, invalid credentials, approval and secret masking. Never submit live keys to this interface.

## Part 9.1: authorization recovery
No migration or new scheduler required. A vendor may select the same plan and cycle again to reopen a remotely verified created mandate. For an uncertain creation response, an authorized server operator can inspect the Razorpay dashboard and run `php artisan payments:recover-mandate LOCAL_ID sub_REMOTE_ID`. This only attaches a matching created subscription; it does not create a charge or grant entitlement. Never guess remote IDs or delete unresolved intents. Test in Test Mode. Terminal replacement and missed recurring charge recovery remain outstanding.

## Notification Part 1: database inbox
Run `php artisan migrate --force` before accepting traffic, then clear/rebuild caches. Order model creation and status/payment changes write database notifications for the customer and current active shop owner. Existing transactional order writes include notification inserts; no email or queue worker is required for this part. Test rollback, cross-account access, status changes and mark-read actions. Admin inbox is available but admin event producers are not yet included. Bulk query updates bypass Eloquent observers; audit those paths before production. Email, queued delivery, preferences, header badges, real-time broadcasting and retention are subsequent work. See PAYMENT_PENDING_TASKS.md for deferred payment work.

## Notification Part 2 — header polling
Deploy after Notification Part 1. Publish `public/js/notification-bell.js` with the application; no npm build is required for this file. Clear caches and rebuild Blade views. Authenticated headers poll their own panel feed every 30 seconds while visible. Feed requests are throttled and private/no-store; POST read actions use CSRF. No additional queue worker, migration, environment setting or scheduler is needed. Verify all three guards, cross-account UUID rejection, session expiration, unread count and mobile dropdown layout. Polling is not WebSocket delivery; monitor database/request load before scaling.

## Notification Part 3 — queued transactional email
No new migration if the original jobs and failed_jobs migration has been applied. Email is disabled by default. Set ORDER_NOTIFICATION_EMAIL_ENABLED=true only after configuring the mailer and verifying recipient email addresses. The job explicitly uses the database connection and notifications queue, regardless of QUEUE_CONNECTION. Database notifications remain unchanged. Only active, verified registered customers and active, verified current shop owners receive email. Guest email and unverified accounts are intentionally excluded.

Example staging environment (replace placeholders, never commit secrets):
```dotenv
ORDER_NOTIFICATION_EMAIL_ENABLED=true
QUEUE_CONNECTION=database
MAIL_MAILER=log
MAIL_FROM_ADDRESS=orders@example.com
MAIL_FROM_NAME="Your Store"
```
For real delivery configure MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_SCHEME (smtp or smtps as required by provider), and an authorized MAIL_FROM_ADDRESS. Use a verified sender domain and SPF/DKIM/DMARC. Never use the log mailer for live customer data. Clear/rebuild config cache after changes.

Local one-off test: `php artisan queue:work database --queue=notifications --stop-when-empty --tries=3 --timeout=45`. Production: add notifications to the existing database worker queue list (e.g. `--queue=default,notifications`) or run a dedicated supervised worker `php artisan queue:work database --queue=notifications --sleep=3 --tries=3 --timeout=45`. Set database retry_after above 45 seconds (default 90); configure SMTP network timeouts below worker timeout. Restart workers after deployment. No additional cron is required. Inspect `php artisan queue:failed` and retry individual reviewed jobs with `php artisan queue:retry UUID`. Do not blindly retry all jobs. Test commit/rollback, active/verified recipient checks, status changes, SMTP failure, worker restart and retry. Emails are dispatched after commit; enqueue errors are reported and do not intentionally fail checkout, but no durable outbox exists to recover enqueue failures. SMTP delivery is at-least-once and retries can duplicate mail. Bulk updates bypass observers. Email preferences, admin event producers, and runtime testing remain pending. Keep email disabled until testing is complete.

## Notification Part 4 — Business alerts
Run `php artisan migrate --force` before enabling traffic. New observers send best-effort post-commit database alerts to active super admins and active shop owners; email uses the existing ORDER_NOTIFICATION_EMAIL_ENABLED switch and database notifications queue. No new SMTP settings. Run `php artisan notifications:subscription-expiry` to test the daily scheduled reminder; it deduplicates per subscription end date and recipient using business_alert_keys. Preserve existing scheduler and worker. No permanent local worker is required. Alerts do not backfill history. Eloquent bulk updates, query-builder inventory/refund writes, variant stock and inactive owners are not covered; verify event paths before production. Email is plain text and retries may duplicate delivery. Do not prune deduplication keys without a retention policy. Test with non-production accounts; seeders using Eloquent may generate alerts. Runtime testing remains required.

## Notification Part 5 — preferences
Run `php artisan migrate --force` and `php artisan optimize:clear` on deployment; restart existing queue workers with `php artisan queue:restart`. No additional environment variables or workers. Existing ORDER_NOTIFICATION_EMAIL_ENABLED remains the master switch. Super admins can change global email categories with password confirmation; all active accounts can set personal email preferences. Defaults preserve prior behavior (enabled). Both email jobs recheck preferences at delivery time; database inbox alerts remain mandatory. Preferences are keyed by guard and actor ID, not shop. Event categories map existing notification titles; new titles fall back to Other. Password reset and verification emails are not affected. Test all three guards, global override, queued opt-out, CSRF, unauthorized global access, and existing notification delivery before production. No runtime tests performed.

## Notification Part 6 — optional Reverb transport
Default: NOTIFICATION_REALTIME_ENABLED=false. Existing polling continues every 30 seconds. No new migration or required dependency while disabled. To enable on staging, install `composer require laravel/reverb`, then `php artisan reverb:install` (review generated configuration and do not overwrite custom routes or bootstrap), `npm install pusher-js`, `npm run build`. Preserve the supplied Vite entry and existing panel session middleware. Commit updated dependency manifests and lockfiles. Set unique REVERB_APP_ID, REVERB_APP_KEY, REVERB_APP_SECRET, REVERB_HOST, REVERB_PORT, REVERB_SCHEME for server-side publishing; set NOTIFICATION_WS_HOST, NOTIFICATION_WS_PORT, NOTIFICATION_WS_TLS for the public browser endpoint. Never expose the secret. Set NOTIFICATION_REALTIME_ENABLED=true only after assets are built and the server is available. Configure Reverb allowed_origins to the actual frontend hostname, not wildcard. Keep BROADCAST_CONNECTION unchanged; this implementation uses the Pusher-compatible SDK directly and guard-specific authorization routes, not the default broadcast auth route. For local testing use host 127.0.0.1, port 8080, scheme http, browser TLS false, and `php artisan reverb:start --host=127.0.0.1 --port=8080`. For production use a supervised Reverb process behind an HTTPS WebSocket reverse proxy with Upgrade headers and public TLS port 443; internal publishing may use loopback HTTP. Run optimize:clear, rebuild config cache and restart workers/Reverb on deployment. No new queue is required. Publishing is best effort after commit, synchronous with a short timeout; failure is logged and polling remains active. Only an opaque refresh signal is sent, never notification contents. Test cross-guard channel denial, CSRF, inactive accounts, reconnect, rollback, server outage, multiple tabs and logout. Existing subscribed sockets may remain until disconnected; they receive only refresh signals, and all content still requires an active authenticated HTTP session. Runtime and actual WebSocket testing are outstanding. Disable the feature and clear config cache if the optional asset or server is unavailable.

## Notification Part 7 — Email templates
Run `php artisan migrate --force` before restarting notification workers. Super admins can manage templates via Notification Preferences > Email templates. Templates are plain text and escaped in HTML emails. Variables: `{title}`, `{message}`, `{order}`, `{app}`. Restore removes the override. Existing preferences and email enable flag still apply. No new dependencies or environment variables. Preview, test sends, delivery history and runtime testing remain pending.

## Notification Part 8 — preview and retention
Set `NOTIFICATION_RETENTION_DAYS=180` (30–3650). The daily scheduler deletes only notifications read and created before the retention cutoff. Back up before enabling the scheduler; unread notifications are retained. Manual command: `php artisan notifications:prune-read --days=180`.
Template preview uses synthetic data. Test email sends synchronously only to the active verified super admin's own address, requires password confirmation and enabled notification email; use MAIL_MAILER=log locally. Transport acceptance is not proof of delivery.
Use `php artisan queue:failed` and `php artisan queue:retry <uuid>` for individually reviewed notification failures; retry can duplicate mail. Delivery history, durable deduplication, variant inventory alerts, bulk update coverage and full integration tests remain pending.

## Notification completion follow-up
Run migrations before serving traffic. New notification emails are persisted in an outbox and processed by `php artisan notifications:deliver-emails` every minute via the existing scheduler. Existing queued jobs still require the notifications worker. The new command sends synchronously in bounded batches of 50. Configure SMTP timeouts. Failed rows can be retried by a super admin under Email Templates > Email delivery history. Processed includes preference skips; it is not proof of delivery. Sending rows left by process crashes require manual provider verification before retry; do not blindly reset them. SMTP cannot guarantee exactly-once delivery. Protect outbox payloads and backups as private data. Variant alerts use the parent product stock threshold and Eloquent events. Arbitrary bulk updates, historical backfill, outbox retention, automatic retry/backoff for new outbox rows and integration tests remain outstanding. Keep email disabled until verified.


## Stabilization update
Clear compiled views with `php artisan optimize:clear` and `php artisan view:cache`. Customer email verification requires working mail and correct APP_URL; signed links require the same logged-in customer. No new migrations. Existing outbox processed rows are historical ambiguous results.

## Stabilization 2
No migration or new dependency. Clear caches and test shop settings, product report, admin owner messaging, staff password setup mail and product refresh with permitted and denied accounts. Staff setup uses existing vendor password reset broker and requires configured mail. Verify cross-shop access is denied.

## Stabilization 3
No migration required. Clear caches and run `php artisan test --filter=OrderWorkflowPolicyTest` after installing dev dependencies locally. Verify activity history with authorized and unauthorized accounts across two shops. Do not run database-resetting tests against production.

## Global website settings — Part 1
Admin > Website Settings (super admin only). Uses existing website_settings table; no migration. Ensure `php artisan storage:link` and writable storage/app/public/branding. Uploaded raster images are validated and stored as uploaded, not converted. Old images are retained to avoid deleting shared assets; review unused branding files manually. Currency, payment icons, theme colors, tracking scripts, hours, maintenance and timezone remain deferred. Test saving and storefront rendering before production.

## Phase 1 global settings revision
Use the existing admin route and latest sidebar; clear caches. Test all six tabs, invalid input, unauthorized access, image uploads and storefront display. No migration. Existing branding files retained.

## Vendor shop settings
Run `php artisan migrate --force` for the new shop social/SEO columns. Public storage link and GD with WebP support are required for branding uploads. Confirm shop isolation, permissions, public contact consent and suspended shop visibility before deployment. Old branding images are retained; plan safe orphan cleanup later.

## Persistent cart
Run php artisan migrate before serving traffic. Customer carts use a database row per user; guests use an encrypted HTTP-only 30-day cookie (20 distinct lines). Merge uses maximum quantity for duplicate lines, capped at 100 distinct customer lines; unavailable lines remain removable. Test login, logout, session expiry, variants, two accounts, stock changes and checkout rollback. Guest checkout remains pending. Runtime tests not executed.

## Guest checkout
Guest checkout uses nullable user IDs, private 256-bit recovery codes stored as hashes, and the existing order/payment transaction. Run migration. Guest coupons, email confirmation, account linking and separate billing addresses are deferred. Test COD, Razorpay, duplicate submissions, recovery and cross-account denial before production. Do not log recovery codes or checkout request bodies.

## Customer account update
No migration required for this patch. Test two distinct customer accounts, guest order denial, reorder with deleted variants or insufficient stock, cart rollback, order history and pending Razorpay payment. Run route and Blade cache checks.

## Source archive hygiene
Exclude .env, storage logs/private files, compiled views, local audit reports and source bundles from distribution. Keep production APP_KEY stable and back up secrets securely. Ignore rules do not remove previously tracked files.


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

Phase 1 loader/catalog package: copy full replacement files; no migrations, reseeding or asset build required for static loader. Run optimize:clear, app:check-health, app:audit-routes, view:cache, route:cache, optimize:clear, test, and optional Node loader test. Hard refresh admin/vendor panels. Keep database-backups directory and SQL exports private and excluded from source. Cache store must support shared atomic locks and durable cursors for scheduled payment maintenance; do not flush cache during maintenance. Native PHP hosting only. See PHASE1_LOADER_FINAL_UPDATE.md.


## Panel UI and dashboard stabilization (latest source: `.env.zip`)
- Shared management overlay now uses a 90% dark background and standalone white CSS spinner. The incoming loader starts before the sidebar is parsed and waits for DOM and Tabler font readiness (12-second fail-safe); navigation shows immediately and back/forward-cache restoration clears it. AJAX remains non-blocking with request accounting and timeout. Downloads and automatic notification GET polling are excluded.
- Preload the exact local Tabler WOFF2 URL; keep normal Laravel navigation and existing theme styles; no SPA or new dependency. Local bundled jQuery and local SweetAlert replace duplicate external scripts. Stable asset URLs allow browser caching; a full HTML navigation still occurs. Loader CSS/JS version query updated to v=2.
- Added missing Products-style headers on 23 pages; all 174 direct management layout pages have a heading. Corrected 196 literal unsupported Tabler icon occurrences in 87 Blade files; 32 plain hover listing tables standardized; backend Bootstrap pagination; specialized detail tables intentionally retained. Removed rendered sample-only Boron links pointing to absent static HTML; kept actual application links. Corrected shared header/guard routing, flag paths, default avatar and stale authentication logo paths.
- Both dashboards use live database metrics, recent tables, order/payment status, 30-day order-created and net-recorded-payment graphs; vendor data is scoped to its shop and only available to verified shops with module permissions. Admin metrics honor relevant permissions; customer data only for super admin. Net payments are not profits, cash-flow timing, or withdrawable funds. Replacement credit is not counted as a new purchase.
- Verification: 369 PHP syntax passes, Node syntax passes, 6 isolated loader tests pass, static literal asset/icon/include checks pass. No installed Laravel vendor directory/live DB/browser integration; runtime testing remains pending. Three legacy unused controller view references and their namespace/schema inconsistencies remain documented; no financial recovery logic changed.
- Install: extract into project root; `php artisan optimize:clear`, `php artisan app:audit-routes`, `php artisan view:cache`, `php artisan optimize:clear`, `php artisan test`; optionally `node --test tests/Browser/panel-loader.test.cjs`. No migration, reseed, new dependencies, build, or env change for this patch. Hard refresh once (Ctrl+F5).
