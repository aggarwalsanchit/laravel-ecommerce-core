# Phase 1 — wholesale pricing and checkout delivery enforcement

Apply over the previously delivered phase1-delivery-controls.zip. Back up changed files first. No new migration or reseeding is needed if the previous delivery migrations and DeliveryRuleSeeder were applied.

## Changes
- The quantity pricing component is included inside the purchase section after variant selection and before quantity/Add to Cart/Buy It Now. Equal-sized tier cards show range above price; four desktop columns, three tablet columns and two mobile columns. The selected tier has an accessible pressed state; selection sets the minimum quantity for that tier. The live estimate includes whole-order product subtotal (excludes shipping and other adjustments). Existing backend price rules and stock limits remain authoritative. The main product headline price remains the existing unit price.
- Delivery estimates expose structured allowed, blocked, invalid, unconfigured and unverified decisions. Checkout uses these decisions rather than parsing messages. Each shop in the cart must pass for the actual shipping address, not billing address or a PIN typed on a product page. Applies to guest and registered COD, new Razorpay initiation and order creation after payment capture. Existing pending gateway attempts are not cancelled by this patch; if restrictions change before capture/order creation, the existing review path is used, not an automatic refund. No payment policy gates removed.
- India-only checkout; missing rules, invalid PINs or unavailable postal validation stop checkout. Unknown pickup geography stops checkout if geographic restrictions exist. This is deliberately conservative; postal-provider outages can prevent checkout even when a storefront indicative estimate is shown. No live carrier serviceability is asserted.
- Existing admin restrictions, shop restrictions and enabled vendor restrictions are reused. No changes to saved addresses, pricing tiers or products.

## Install
```cmd
php artisan optimize:clear
php artisan migrate:status
php artisan db:seed --class=DeliveryRuleSeeder
php artisan view:cache
php artisan app:audit-routes
node --test tests/Browser/delivery-estimate.test.cjs tests/Browser/quantity-tier-display.test.cjs
php artisan test --filter=StorefrontOutreachTest
```
Run PHP tests only against an isolated test database. Hard refresh browser (Ctrl+F5). If a delivery migration is pending, back up and run php artisan migrate before seeding.

## Acceptance checks
1. On the sample suit select 10, 11, 100, 101, 300 and 301 units. Confirm correct unit price, subtotal, selected tier, cart and checkout totals. Check normal product without tiers and quick view. Check mobile widths.
2. Configure a restricted exact PIN and a restricted prefix using admin delivery controls. Attempt COD and Razorpay for that address as guest and registered customer. No new order or remote payment attempt should be created. Verify inventory holds roll back. Check multi-shop cart with one restricted shop.
3. Enable a vendor rule, test its restriction, then disable it and verify marketplace rules apply. Check that admin restriction cannot be overridden. Test allowed, invalid and postal-provider unavailable cases; checkout should block the latter two. Recheck actual saved shipping address after switching addresses.
4. For a test payment already in progress, add a restriction before capture; confirm financial review rather than automatic fulfilment/refund. Existing pending payment pages are not proactively disabled by this patch. Test scheduler and retry behaviour on staging.

## Validation / limitations
All six changed/new PHP source and test files pass php -l. JavaScript syntax passes. Six existing delivery JavaScript tests and three new quantity display tests pass. Composer dependencies and SQLite extension are absent here; full Laravel tests, browser rendering, concurrent policy changes and actual Razorpay flows remain unverified. Postal lookup may execute within checkout transactions, so verify latency and provider reliability before production. This patch does not make test-only payments live or guarantee courier serviceability.
