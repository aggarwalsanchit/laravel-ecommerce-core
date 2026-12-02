# Phase 1 — Update 1: Payment and seller finance (test release)

Base: resources(2).zip + phase1_email_finance_release_candidate.zip. This is an incremental patch; install the earlier email/finance release first if not already installed. The cumulative archive includes both patches, with Update 1 taking precedence. No .env, stored data or vendor dependencies included. Stop web/queue/scheduler workers and back up the database and code before replacing files. Resolve or record in-flight payment attempts before upgrading. Never run migrate:fresh on existing data.

## Part 1
- Centralized Razorpay prepaid order creation and confirmation retained. New prepaid payments require test keys; combined shop payments require APP_ENV=local/testing. Separate orders, billing snapshots and payment allocations are created in a single local transaction after a captured amount and order reference are verified. Shared payment ID is stored separately from the unique per-order transaction_id. A coupon entered by the customer requires one shop. Prices, stock, coupons and shop status are revalidated after capture; mismatches go to review, not automatic refunds.
- Stock reservations use a 20-minute target window, checkout row locks and release on reconciliation when the remote payment state is safe. Expiry is not a provider-side payment cancellation. Authorized/uncertain/captured payments may retain holds for review. Older pending/initializing attempts receive a new 20-minute review window. Completed shared payments are checked read-only for financial inconsistencies within the 30-day scheduler window. Late captures require manual review. Stock editing and concurrency still require runtime testing.
- Failed payment notifications go to the verified email address where available, once recorded per attempt; SMTP and retries need testing. Payment method (card, UPI, netbanking etc.) is recorded from gateway response for new prepaid payments; no sensitive card numbers are stored. Previous records are not backfilled.
- Signed dispute/refund events flag linked shared attempts for manual review and block affected fulfillment/settlement. Existing single-payment refunds remain; new shared allocation refunds, automatic recovery, reversal and refund feature expansion are Phase 2. Shared-payment cancellation is intentionally blocked until supported. Do not accept real payments using this test release.

## Part 2
- Seller finance uses existing order billing snapshots. Pending, eligible, simulated and processed Route test allocations are separated. Amounts are accounting estimates, not actual withdrawable cash. Eligibility defaults to 7 days after delivery, and bank proof, payment, shop, refund, exchange and dispute checks apply before recording a transfer.
- Admin and vendor CSV earnings statement; vendor is scoped to its shop. Amount columns are integer paise. Test settlement references, provider transfer IDs and settlement statuses are recorded. Simulations never move money.
- Optional Razorpay Route test API integration maps an existing test linked account to a local verified third-party shop. Admin confirms password to submit test transfer. Test transfers are held at provider; uncertain requests are not automatically retried. Reconciliation reads provider state and matches the reference. No actual bank payout, KYC onboarding, settlement release, UTR retrieval, automatic payout scheduler, PDF settlement statement, live dispute resolution or live settlement notification flow is implemented. Test transfer notification uses existing business alerts. Provider transfer/settlement status is not evidence of real money movement.

## Install
Install previous release first or use cumulative archive. In Windows CMD from project directory:
```
composer require dompdf/dompdf
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan permission:cache-reset
php artisan view:cache
php artisan app:audit-routes
php artisan test
php artisan app:check-phase1
```
Dompdf command only needed if not already installed. Two new migrations add reservation and allocation fields plus Route test tables. Add settings to your existing .env (never overwrite its key/secrets):
```
APP_ENV=local
RAZORPAY_ENABLED=true
SETTLEMENT_ELIGIBILITY_DAYS=7
SETTLEMENT_SIMULATION_ENABLED=true
ROUTE_TEST_ENABLED=false
```
Use your own rzp_test_ credentials and webhook secret; configure SMTP. To use Route test calls, enable Route in Razorpay test account if supported, create a test linked account there, set ROUTE_TEST_ENABLED=true, clear config, then:
```
php artisan payments:check-route-account acc_YOUR_TEST_ID
php artisan payments:bind-route-test-account 3 acc_YOUR_TEST_ID
php artisan payments:reconcile-prepaid
php artisan payments:reconcile-route-test
```
Replace 3 with the actual local shop ID. Route and simulation require local/testing and test keys; Route test option takes precedence in the finance view when enabled. The scheduler checks attempts every five minutes and test transfers every fifteen minutes; run `php artisan schedule:work` and `php artisan queue:work` in separate terminals. Do not change test gateway keys while payments or transfers are unresolved. Use `/admin/finance`, `/admin/finance/checkout-attempts`, `/marketplace/finance` and both payment transaction pages. Configure signed Razorpay webhooks (captured, failed, refund and dispute events as supported) to `/webhooks/razorpay` on a reachable staging URL.

## Verification required
- Test single-shop registered and guest checkout, then two different shops with one payment. Compare sum of local payments with provider amount; confirm each order and correct commission snapshot. Test repeated callback and webhook.
- Check checkout_stock_reservations during checkout, after capture and after expiry. Try concurrent purchases of the last available unit from separate sessions. Test stock/price changes and late captures; verify review record and do not pay twice.
- Check admin/vendor payment details, shop isolation, CSV output and payment failure email. Test signed webhook and invalid signature.
- Deliver test orders, set eligibility days to 0 for local testing if desired, verify pending/eligible totals, simulate once and check duplicate prevention. Use separate order for Route test; verify actual provider test record and reference. No real settlement is performed.
- Run added PhaseOnePaymentSettlementTest along with existing tests. SQLite test requires pdo_sqlite; MySQL runtime and contention tests need actual MySQL. This environment has no Composer vendor tree or PDO DB driver; Laravel/Blade, migrations, SMTP and provider API transactions have NOT run here. PHP syntax checks do not establish production readiness. New payment/settlement code is a test candidate. Existing single-order refund protections are retained, advanced refunds/Stripe/PayPal deferred to Phase 2. Real-money production rollout remains blocked pending approved provider arrangement, safe refund/dispute procedures and end-to-end validation.
