# Phase 1 delivery controls

Install on top of the December 11 delivery-seeds update. Extract the ZIP into the Laravel project root, back up existing files/database, and run:

```cmd
php artisan optimize:clear
php artisan migrate
php artisan db:seed --class=DeliveryRuleSeeder
php artisan view:cache
php artisan app:audit-routes
node --test tests/Browser/delivery-estimate.test.cjs
php artisan test --filter=StorefrontOutreachTest
```
Run PHPUnit only with an isolated test database. No database reset is needed. The optional suit sample seeder is unaffected. The new migration defaults existing products to zero preparation days and existing shops to admin-managed delivery rules. The previous delivery-rule migration and seeder must be installed first.

## Customer
On a product page, the logged-in active customer's default Indian address (or first saved Indian address if no Indian default exists) supplies the PIN. Only a valid six-digit PIN is prefilled. The same JavaScript request as manual Check runs automatically. Customers can type another PIN without changing their address. Guests and customers with no usable saved PIN still check manually. Product page is already private/no-store; estimate response is also private/no-store. Quick-view fragments are initialized if they contain the delivery form. Sign-in without page reload may require reopening the product page to obtain the saved PIN.

## Product
Admin and Vendor > Products > Create/Edit > Additional preparation days. Zero to 90 days. Added to both ends of a positive estimate, never to a rejection. Example: transit 2–4 calendar days + preparation 5 = 7–9 calendar days.

## Vendor
Vendor > Shop Settings > Delivery estimates. Available after admin enables the shop. Uses existing verified shop postal code; change it through verified business profile. Create/remove default, same_district, same_state, other_state, exact PIN or prefix rules. Only authorized verified active vendors with manage_store_settings can mutate their own shop. Vendor rules live in a separate table and are ignored when disabled. Existing admin rules are not editable by vendors.

## Admin
Admin > Storefront Builder > Campaigns & Delivery > Vendor delivery permissions. Enter shop ID, enable/disable. Review saved vendor rules in the table. Admin can set a shop-specific rule in the existing Default and shop delivery policies section, which takes precedence over matching vendor rules. Disabling vendor control preserves the rules but removes their effect. Marketplace explicit PIN/prefix rules outrank vendor positive rules, and known applicable restrictions block positive estimates. Geographic restrictions depend on available postal lookup information; if unavailable the default estimate is indicative only. There is no individual approval workflow for each vendor rule. No checkout enforcement, actual courier availability or shipping-fee calculation changes are included.

## Test manually
- Sign in with default Indian shipping address; open product page and confirm automatic result below PIN field. Change PIN and click Check; address must remain unchanged.
- Guest and account without saved address: no automatic request.
- Set preparation days to 5 on a product; compare result with a 0-day product.
- Enable a shop's vendor delivery permission, set a custom rule, and verify storefront. Disable and check fallback. Verify another vendor cannot edit the first shop's rules.
- Add a marketplace restricted PIN and check that an enabled vendor cannot bypass it.
- Verify admin and vendor create/edit forms and mobile product layout.

Validation: modified PHP source files passed php -l; six JavaScript tests passed. Laravel feature tests, actual migrations, Blade compilation and browser testing require your local Composer dependencies/database. Do not interpret indicative estimates as carrier guarantees.
