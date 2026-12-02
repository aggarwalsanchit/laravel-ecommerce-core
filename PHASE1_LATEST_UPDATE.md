# Phase 1 consolidated update — based on resources(2).zip

## Install over the exact latest project
1. Back up the current source and MySQL database. Extract this changed-files patch at the project root, replacing matching files. Do not replace the existing `.env` or storage directory. No Composer dependencies were added.
2. Run `composer dump-autoload`, `php artisan optimize:clear`, `php artisan migrate`, `php artisan permission:cache-reset`, `php artisan view:cache`, `php artisan app:audit-routes`, `php artisan test`. Clear browser cache / Ctrl+F5. Do not run migrate:fresh or seed.
3. Set up the scheduler: `php artisan schedule:work` in local development, or run schedule:run once per minute in production. The existing mail and reconciliation tasks are retained. The prepaid reconciliation command is now scheduled hourly.

## UI
- Separate collapse IDs for Static Pages and Notifications and unique sidebar group IDs. Corrected several admin attribute active-route checks. Fixed undefined admin variable in empty users, roles and permissions tables.
- Shared primary button color, card and modal styles, SweetAlert popup and flash-toast styles applied to the shared admin/vendor layout. Page-specific markup was not individually redesigned or visually tested.
- Non-blocking top progress strip with delayed spinner and explicitly estimated percentage. It does not implement SPA navigation or claim to measure network progress. Existing requests are not intercepted or duplicated. Slow queries and internet latency remain possible.
- Responsive checkout cards, product summary, shipping and discount breakdown, payment instructions, OTP and billing fields, and a clearer prepaid payment screen. Existing form actions and validation are retained.

## Finance model
Customer checkout continues to use the marketplace Razorpay gateway; COD remains supported. Existing commission/subscription billing snapshots are reused. Vendor-owned gateway credential submission and review routes removed, old encrypted data retained in the database. Vendors retain accepted payment-method preferences. Admin > Payments > Seller Settlements and Checkout Attempts; Vendor > Earnings & Settlements (view_withdrawals permission, verified third-party shop).

Seller allocations are derived from immutable order billing snapshots; admin and vendor pages show scoped gross receipts, commission/seller allocations on fully paid orders, eligibility estimates, refunds and review states. Owned-store snapshots are excluded. No actual bank transfer, withdrawal or wallet balance is provided. The ledger conservatively flags refunded orders, exchange activity, bank changes and mismatches for review instead of attempting to calculate a final payable amount. Actual provider fees, statutory withholding, chargebacks, transfer reversals and tax reconciliation are not yet modeled. Simulation records are independent of real financial balances.

Optional local-only simulation in existing `.env`:
```
SETTLEMENT_ELIGIBILITY_DAYS=7
SETTLEMENT_SIMULATION_ENABLED=true
```
Requires APP_ENV=local/testing, Razorpay test key, admin password, fully paid delivered order past eligibility date, verified third-party shop, complete bank profile and reviewed bank proof. Duplicate simulations blocked by unique order ID and transactional locking. The date is an eligibility setting for testing, not permission to hold funds in live operations. No live transfer endpoint is present. Production simulation must remain disabled.

Captured prepaid attempts require matching gateway payment, amount, currency and no refund before order creation. Uncertain capture callbacks are redirected to a review screen. Already-authorized/refunded gateway attempts do not automatically reopen payment. Admin can inspect attempts without exposing encrypted payload. Use `php artisan payments:reconcile-prepaid --attempt=UUID` for recovery. Gateway initialization uncertainty may still require manual investigation. Existing single-shop online checkout limitation remains; COD supports eligible multi-shop orders. Stock reservations, automatic refund of unfulfillable captured checkouts, multi-shop single payment allocation, live Route onboarding/transfers, payout reconciliation, refund reversals and finance notifications remain open. Do not deploy for live funds.

## Validation performed here
All source PHP files under app/routes/config/database/tests/bootstrap (excluding generated cache) were linted. Node syntax checks on loader and checkout scripts (Blade variables replaced with harmless test literals). Nine standalone date-independent settlement policy cases passed; Laravel PHPUnit tests added but not executed. Sidebar collapse ID uniqueness checked. Historical exception messages in the supplied log were examined; logs are not included in the patch. Laravel cannot boot here because vendor/autoload.php is absent and PHP lacks the required database extensions; Blade compilation, route audit, migrations, browser tests, SMTP, and Razorpay tests must be run locally. The ZIP is a targeted release candidate, not a claim of error-free or complete Phase 1.

## Acceptance tests on Windows
- Run migrations and route audit; compile all views; run existing and new PHPUnit tests.
- Open both panels (including empty user/role/permission lists), expand Static Pages and Notifications independently; check dark/light theme and responsive navigation. Confirm progress strips on navigation, AJAX and slow requests; no stuck loader on failed request/back/forward.
- Registered and guest checkout: test address/coupon/OTP, same/separate billing address, COD and test Razorpay success/failure/close/retry; only verified captured payment creates an online order; confirm no duplicate order and correct stock. Configure email delivery.
- Inspect seller settlement page as admin and two unrelated vendors; verify scoped rows, amounts and old billing model snapshots, seven-day delivery eligibility, refunds/review, rejected and duplicate simulation attempts. Test admin-only endpoints and permissions.
- Confirm actual bank payout is disabled; do not use real cards or live API credentials for these tests.
