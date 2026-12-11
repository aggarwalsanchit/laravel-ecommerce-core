# Phase 1 – Wholesale contact and Quick View

Apply after the Phase 1 delivery controls and tier/checkout patches. This patch includes the latest sample-price display files. It does not modify the checkout pricing or delivery restrictions.

## Changes
- Vendor sidebar: Wholesale Contacts (verified shops with edit_products permission).
- Vendor Edit Product: shortcut to the existing wholesale rules form with the current product selected; existing product-specific contact is prefilled. Foreign-shop product IDs are rejected by the controller.
- Existing rule scopes remain available: all shop products, individual product, category, size, color, attribute and attribute value. Existing rules and consent requirements remain unchanged. Removing a specific rule falls back to other applicable rules, including an all-shop rule. Product names replace numeric product IDs in the rule list where available.
- Shared product detail template renders a compact public business contact notice immediately after the stock progress section, before variant selection and quantity pricing. If stock progress is hidden, the notice remains before purchase/out-of-stock controls. Notice only appears for matching rules. Existing variant-specific JavaScript keeps the notice in sync with the selected variant.
- Active Quick View route delegates to the same product detail controller and template, so min/max prices, price tiers, sample price, subtotal and wholesale notice use the same implementation. The unused older catalog quick fragment is not modified.

## Apply
Back up matching files and extract ZIP at the Laravel root. Run `php artisan optimize:clear`, `php artisan view:cache`, `php artisan app:audit-routes`. No new migration or seeding is needed if the existing shop_wholesale_contacts migration has been applied. Hard refresh the browser. If the table is missing, run normal pending migrations.

## Verify
1. Sign in as verified vendor, go to Wholesale Contacts, select All shop products, enter a public business phone in international format and consent, save. Open two products and their Quick Views; notice should appear for both.
2. Open Edit Product and Manage wholesale contact for this product. Save a different phone. The selected product should override the all-shop contact. Remove that rule; the shop contact should return.
3. Remove all applicable rules; no notice should appear. Verify cross-shop product IDs are rejected and other shops' rules cannot be removed.
4. Open tier sample in product detail and Quick View. Verify min/max headline, sample price, four cards, quantity selector, live subtotal and actual cart price at quantities 1, 10, 11, 101 and 301. Verify standard product layout remains unchanged.
5. Run `node --test tests/Browser/quantity-tier-display.test.cjs tests/Browser/wholesale-contact-layout.test.cjs` and `php artisan test --filter=StorefrontWholesaleQuantityTest` against an isolated test database.

Validation in this environment: PHP lint of changed controller passed; 5 Node tests passed (3 existing pricing tests, 2 new layout/contact tests). Laravel runtime and real browser rendering were not executed because Composer dependencies/database are unavailable. No live test account or real public contact number is created by this patch.
