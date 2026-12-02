# Phase 1 Update 2 — Subscription, commission and emails

Base: resources(2).zip + phase1_update1_cumulative.zip. Apply incremental ZIP only after Update 1; cumulative ZIP includes all files from Update 1 with Update 2 overrides. Back up the source and database and stop workers before applying. No fresh migration or seeding.

## Changes
- Keep recurring mandate history. New mandates can be started only after all previous mandates are terminal and there is no conflicting pending or paid period. Paid entitlement still requires verified captured payment. Uncertain cancellation is retained for review rather than retried blindly.
- Prepaid subscription gateway creation commits a local intent before requesting an order; unresolved creation cannot be cancelled or replaced from vendor UI. Recover a known existing gateway order via `php artisan payments:recover-subscription-order LOCAL_ID order_REMOTE_ID` after checking provider dashboard. Do not reset intent blindly if a provider response is missing. Existing historical records with unknown creation outcomes may require manual review.
- Subscription payment confirmation, failed prepaid attempt, renewal, cancellation request, mandate status/attention, expiry notifications use the existing preferences, templates and durable business outbox. Nine new template keys; 80 total registered keys including Update 1. Existing passwords, OTPs, email verification and default template restoration unchanged.
- Subscription PDF payment receipt for paid records, accessible to super admin or verified own-shop owner. Existing PDF attachment flag controls paid-subscription email attachments. Receipt is a commercial payment receipt, not a statutory tax invoice. Current shop name is shown; no immutable seller tax snapshot is claimed.
- Commission CSV export uses original order billing snapshots (including unpaid/cancelled orders with status columns). Values in integer paise, not realized commission revenue or settled proceeds; shop scoped for vendor, spreadsheet formula protection.
- Email audit reports saved registry keys and delivery state counts, returns nonzero if failed or interrupted deliveries exist; does not automatically resend ambiguous SMTP sends.

## Apply
```
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan permission:cache-reset
php artisan view:cache
php artisan app:audit-routes
php artisan test
php artisan notifications:audit-delivery
php artisan app:check-phase1
```
Install `dompdf/dompdf` if absent. Keep Razorpay test credentials and local/test mode. Existing scheduler and queue worker must run. For mail test: `php artisan app:check-phase1 --send-test=customer@example.com` with Mailpit or configured SMTP. `php artisan notifications:deliver-emails` processes outbox; `php artisan payments:sync-recurring`, `php artisan payments:reconcile-subscriptions`, `php artisan notifications:subscription-expiry` run maintenance manually. Configure signed Razorpay subscription events including `subscription.charged` and payment.failed/payment.captured. Verify actual inbox and link actions, do not infer delivery from SMTP acceptance.

## Test matrix
- New prepaid subscription, verified payment and duplicate callbacks, failed payment, lost gateway-create response, recovered order, pending payment replacement rejected, existing paid plan remains active until expiry, expired period uses commission.
- Recurring authorization, charge, duplicate charge, cancellation at cycle end, uncertain cancellation, terminal old mandate retained, new mandate after expiry, out-of-order webhook and overlapping periods reviewed.
- Admin commission export, vendor own-shop export, cross-shop PDF denial, receipt attachment, template overrides and restore, expiry and renewal notifications, disabled preference, stale/failed mail audit.
- Migration: existing unique shop index removed after adding replacement lookup index. Down migration refuses if multiple mandates exist for a shop; backup restore is required then. Do not roll back without preserving billing records.

## Validation and scope
16 PHP syntax checks and 17 standalone checks passed (80 registry keys). PHPUnit test file included but not executed; Blade compilation, migrations, PDF output, SMTP and recurring gateway behavior require installed Composer dependencies, PHP extensions and MySQL. No live gateway requests were made. Missed recurring-charge webhook recovery beyond existing provider status synchronization still requires verified provider reconciliation/manual review; authorization status alone never grants paid benefits. Full notification event audit and runtime integration tests remain pending. GST/commission statutory invoices are Update 3. PayPal, Stripe and new refund functionality remain Phase 2; existing refund reconciliation retained. Update 1 live payout and shared-payment safeguards remain unresolved. Not a production-ready commercial release.
