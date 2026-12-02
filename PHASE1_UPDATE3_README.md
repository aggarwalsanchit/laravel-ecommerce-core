# Phase 1 Update 3 — PDF statements, customer checkout and GST preparation

Base: resources(2).zip plus cumulative Update 2. Incremental archive requires installed Update 2. The cumulative archive includes preceding consolidated release changes; neither archive is a fresh full source distribution. Back up the database and code first. Stop scheduler and workers while deploying.

## Install

```cmd
cd /d H:\laravel\laravel-ecommerce-core
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan permission:cache-reset
php artisan view:cache
php artisan app:audit-routes
php artisan test
php artisan app:check-phase1
```

Install `composer require dompdf/dompdf` if not already present. Do not migrate:fresh, reseed or change APP_KEY. Restart scheduler and worker afterwards. Migrations add guest checkout/receipt branding fields to website_settings and a product_tax_classifications table. No existing records rewritten.

## Features

* Registered checkout: separate billing/delivery saved addresses or same-as-delivery. The server resolves IDs within the authenticated user's address book. New prepaid attempts encrypt both resolved address snapshots before payment; COD resolves both inside the order transaction. Previously initiated numeric-address attempts remain supported. Previous guest checkout addresses remain supported. No changes to prices, commissions or payment allocation.
* Customer address book: verified customers may explicitly import a shipping or billing address using a linked, verified guest order number. The original guest verification email must match the current verified email, order ownership must match, country and state names must resolve to seeded IDs, and exact existing addresses are not duplicated. Unmatched addresses must be entered manually. Existing address-book defaults are preserved unless no default exists. No automatic import of private address data.
* Admin and vendor Customers pages: Guest Customers button; lists verified unclaimed guest orders grouped by email and currency. Selecting email shows scoped order history. No guest secret, OTP or recovery code exposed. Vendor sees only own-shop orders; once claimed, orders move to registered customer history. This directory is not an account management interface.
* Admin Website Settings > Checkout: disable new guest checkout and OTP requests; existing guest tracking and existing prepaid reconciliation remain available.
* Admin Website Settings > Receipt Branding: custom brand name and footer text for receipt/report PDFs; empty values use app name/default footer. Existing mandatory disclaimers remain. Branding is read at generation time, not historically frozen. Logo and layout customization not included.
* Finance and billing pages: PDF settlement/commission statements, date filters based on order creation date, maximum 366-day range and 500 orders per PDF, CSV remains available for larger reports. Access scopes follow existing finance/billing permissions. Test transfer references explicitly marked as test. No new live payouts.
* Admin Finance > GST readiness: draft HSN codes, rate in basis points (1800 = 18%), review notes, timestamp and seller GSTIN format/record completeness review. Administrator password required for saving. No real GSTIN verification. Draft exclusive-base arithmetic supports CGST/SGST, CGST/UTGST, IGST with integer paise and explicit supply type. Not a tax determination service. No tax rates inferred and no changes to checkout prices, tax totals, payment allocations, original billing snapshots, or invoices. Existing receipt PDFs remain non-statutory. Rates and codes need independent verification.

## Manual regression checklist

1. Registered COD: different delivery/billing addresses, same address, invalid or another customer's address ID rejected.
2. Registered Razorpay test: initiate payment, change saved addresses in another tab, finish; newly created orders retain the original snapshot. Check single/multi-shop allocation and old pending attempts.
3. Guest OTP, guest COD, guest Razorpay, tracking and guest PDF work as before. Disable guest checkout; new guest checkout and OTP rejected, existing tracking and payment completion unaffected; re-enable.
4. Link verified guest orders by email; import shipping and billing from address book. Repeat import, invalid order ID, another customer's order, email mismatch, missing country/state, default address behavior.
5. Admin guest directory: search by email/order; guest order links work. Vendor A cannot see Vendor B orders or reports. Claimed order disappears from guest directory and remains in registered history.
6. Finance PDF: choose date range; verify recorded amounts/currency/order IDs, no real settlement claim; over 500 rows rejected; unauthorized vendor rejected. Commission PDF and CSV still work.
7. Receipt Branding: save brand name/footer; render order and subscription receipts and report; test emailed receipt in scheduler context. Restore blanks and check disclaimer remains.
8. GST readiness: save a draft classification with valid HSN; reject invalid HSN/rate, wrong password; test GSTIN missing/format-only status; verify calculation inputs and output; confirm checkout totals unchanged.
9. Run full Blade compilation, MySQL migrations, Laravel tests and browser smoke tests (including mobile checkout).

## Not completed / release restrictions

GST statutory tax invoices, legal seller/recipient data snapshots, applicable rate/HSN determination, inclusive/exclusive price policy, discounts/shipping/cess, GST registration verification, statutory invoice numbering, e-invoice/IRN handling if applicable, statutory commission/subscription invoices remain pending. The draft calculator is not used to charge any tax. Credit notes and new refunds are Phase 2 as requested; real-money operations still need safe refund/dispute coverage. Existing centralized Razorpay/Route flows remain test-only. Stripe and PayPal remain Phase 2. Do not use the draft calculations to issue tax invoices or assume production readiness.

Static verification: PHP syntax checks for 18 non-Blade PHP files; 9 standalone arithmetic/address hydration checks passed. Three PHPUnit unit tests included but not executed here. No Composer vendor/autoload.php, PDO MySQL/SQLite, mbstring or DOM extensions available in this environment; Laravel integration, DB migrations, PDF rendering, email attachment delivery and browser verification remain pending. No claim of deploy readiness.
