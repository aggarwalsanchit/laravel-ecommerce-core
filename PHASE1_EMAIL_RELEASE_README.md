# Phase 1 cumulative release candidate — email, receipts and release checks

Base: resources(2).zip plus phase1_latest_consolidated_patch.zip. This cumulative patch contains both the previous consolidated changes and the additional email/receipt changes. Replace the files in the project root, not the database, storage, or real .env. Back up first. No new migration in the email extension; the previous settlement_simulations migration is included.

## Install (Windows CMD)

```cmd
cd /d H:\laravel\laravel-ecommerce-core
composer require dompdf/dompdf
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan permission:cache-reset
php artisan view:cache
php artisan app:audit-routes
php artisan test
php artisan app:check-health
php artisan app:check-phase1
```

Dompdf is an additional required dependency for PDF generation. Composer must resolve and install it locally and update your composer.lock; this environment cannot do that. Ensure PHP DOM, mbstring, PDO MySQL, curl and GD are available. Keep composer.lock after installation. Never regenerate an existing APP_KEY or run migrate:fresh. Review the actual output of every command before deployment.

## Mailpit local development

Run Mailpit and open its web inbox at http://127.0.0.1:8025. Edit your existing `.env` (don't replace it):

```env
APP_URL=http://127.0.0.1:8000
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="${APP_NAME}"
MAIL_TIMEOUT=15
ORDER_NOTIFICATION_EMAIL_ENABLED=true
GUEST_ORDER_EMAIL_ENABLED=true
ORDER_EMAIL_ATTACH_PDF=true
```

```cmd
php artisan optimize:clear
php artisan app:check-phase1 --send-test=customer@example.com
php artisan notifications:deliver-emails
```

Keep `php artisan schedule:work` running in a separate window, and use `php artisan queue:work` for other queued jobs if using database queue. For production use a real transactional SMTP provider, verified sender domain, HTTPS APP_URL, production configuration, and a cron running `schedule:run` every minute. Mailpit, log and array transports do not deliver real emails to customers. Do not use real customer data in a shared sandbox. Verify SPF/DKIM/DMARC and actual inbox delivery on staging.

## Email features

- Customer and vendor reset forms use separate password brokers, tokens and routes; reset links are templated, expiry text and private action button remain mandatory. Inactive accounts cannot reset; generic forgot-password responses avoid confirming account existence. A verified address receives a reset-completed alert. Existing sessions have not been independently tested for invalidation after reset.
- Self-registration sends a signed email verification link for customers and vendors; both have resend controls, and authenticated admin users can verify their email too. Existing customers may still checkout unverified but order email requires verification; verify first. Model updates invalidate verification when email changes. Panel accounts need to be signed in to verify; login resumes intended destination. Staff creation and every possible account change are not comprehensively instrumented.
- Guest checkout OTP and guest recovery emails use the same branded transactional layout. Fixed tracking route key (order number, not numeric id); request a fresh link if an older link fails. Guest order messages are sent only to verified guest email. Pending messages can be skipped if an order was linked to an account before delivery; verify that edge case on staging.
- Existing durable outbox covers supported order and payment statuses, business review/catalog requests, inventory and subscription events; additional shop document/profile decisions, exchanges and test settlement alerts are wired. Exact repeated status events are still deduplicated by the existing outbox. Notification preferences and verified-recipient rules remain in force. Failed deliveries can be reviewed/retried by authorized admin; verify inbox delivery rather than treating transport acceptance as proof.
- Admin > Notifications > Email Templates: 69 keys (includes broad fallback categories, security templates, specific order/payment events and business alerts). Edit subject and plain-text body, preview, send test to verified admin email, restore default. Existing broad templates are retained and can apply as fallback when a specific customization is restored. No arbitrary HTML or executable Blade. Security buttons/codes are separate from editable text; test/preview uses dummy data. Defaults use event-provided title/message, which are preserved in code. Not all possible business event variants have a separate template; some use a broader category.

## PDF order bill / receipt

The new order receipt service renders an A4 PDF using Dompdf, from stored order lines, addresses, totals, payment records, and current order status. For new orders color and size names are saved in item options. Customer, guest, vendor and admin order pages have authorized download links. Verified customer/guest emails attach a PDF on order placement and verified payment events, if enabled. No remote assets or PDF scripts. A COD order bill is not evidence of payment; paid and refunded amounts are separately displayed. The document is a marketplace order bill/receipt, not a statutory GST invoice: seller registration/tax rates, HSN, legal invoice numbering and credit note compliance require a separate verified tax workflow. The current seller name is read from shop records; PDFs are generated on demand rather than archived as immutable legal invoices. Existing orders may have only variant SKU snapshots.

## Required staging tests (not executed here)

1. Run migrations and tests on a copy of your MySQL database; confirm route audit and Blade compilation. No missing menu or route, empty data tables, desktop/mobile panel styling, navigation, loader, checkout; test performance with real data and concurrent requests.
2. Reset password for customer and vendor, same email in both guards, expired link, invalid link, inactive account, resend throttling, wrong password, and login after reset. Test registration verification in both guards and admin resend, email change invalidates verification, and old signed link rejected. Verify recipient identity and no secret leakage.
3. Guest OTP, recovery link in a fresh browser, guest order confirmation, account linking, and verified order status emails. Test rapid status changes and registered vs guest recipients. Check vendor/admin review decision and catalog request emails. Customize/preview/test/restore template; ensure OTP/reset links still work. Confirm email retries and SMTP timeout behavior.
4. Place COD and test-mode Razorpay orders; verify order confirmed only after capture, invoice/receipt download and attachment, gateway transaction IDs, refund details, unauthorized download denied across shops and customers. Verify multi-page PDF, Unicode, long product names, addresses and large orders. Test payment failure/close/retry, duplicate callbacks and recovery.
5. Confirm simulated settlement eligibility, verified bank proof, no duplicate simulation, eligible total excludes previously simulated amounts, and notification says no funds transferred. Refund/dispute/exchange holds must be reviewed. Do not use test simulation as evidence of actual disbursement.

## Unresolved release blockers

- Live Razorpay Route account onboarding, linked accounts, transfers, permitted settlement holds, reversals, disputes and reconciliation are not implemented end-to-end. Provider approval and sandbox/live integration tests are required. Simulation remains test-only; vendor-owned gateway routing remains disabled. No real funds were transferred.
- Combined multi-shop single online payment and allocation-aware refund/settlement accounting are not implemented. Online checkout still supports one shop per payment.
- Stock reservation with expiry, automatic safe refund of unfulfillable captured payments, and automated post-settlement refund adjustment remain pending. Existing capture revalidation and manual review are retained. Do not enable live payments with these gaps.
- Full end-to-end email coverage, actual mail delivery, full PDF rendering, migrations, Blade runtime, browser and load tests remain unverified. No guarantee of error-free code or production security is possible from a syntax scan. Composer vendor files and PHP MySQL/DOM/mbstring extensions are absent in the supplied environment. The additional unit test file is included but PHPUnit was not run.
- `app:check-phase1` performs configuration checks and intentionally refuses a production Razorpay release while these known blockers remain. A local pass does not certify deployment readiness.

Status: release candidate for local/staging testing, NOT fully deploy-ready for production marketplace payments.
