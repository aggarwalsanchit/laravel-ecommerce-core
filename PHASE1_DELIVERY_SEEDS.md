# Phase 1 delivery policies and clean seeds

Apply after the final stabilization patch. This ZIP includes the clean default seeders with colors, delivery route correction, new delivery policy migration, admin UI, storefront controller and regression tests.

## Existing database (no reset)

Back up first, extract into project root, then:

```
php artisan optimize:clear
php artisan migrate
php artisan db:seed --class=DeliveryRuleSeeder
php artisan view:cache
php artisan test --filter=StorefrontOutreachTest
php artisan optimize:clear
```

Use an isolated test database for tests. The seeder inserts missing defaults without modifying existing rows. Default DatabaseSeeder calls SystemDataSeeder, which calls DeliveryRuleSeeder and ColorSeeder. No demo catalog data is added. For a clean installation only, `php artisan migrate:fresh --seed` destroys existing data; follow with `php artisan app:create-initial-admin`.

## Configuration

Admin → Storefront Builder → Campaigns & Delivery → Default and shop delivery policies. Shop ID 0 means marketplace-wide; use a real shop ID for shop-specific rules. Rule keys: `same_district` (1–2 days), `same_state` (2–4), `other_state` (4–7), `default` (5–8). All are illustrative calendar-day ranges, not a carrier promise; edit to actual dispatch arrangements. A six-digit PIN or prefix such as `143*` can be added; no invented PIN restrictions are seeded. Existing exact PIN rules remain unchanged. A restricted matching exact or prefix rule wins; shop-specific explicit matches then legacy exact then global explicit matches win over geographic defaults. Geographic rules use postal district (not exact city) and state from destination and product shop pickup PIN, using existing IndianPostalLookup. If postal lookup is unavailable, fallback is labelled as unverified. If postal lookup reports invalid, no fallback is shown. Explicit configured rules do not require postal lookup. Shop-specific default overrides global geographic estimates. Deleting a default removes it until reseeding; use a Restricted rule for deliberate denial. Policies are administered by super admin, not vendor self-service. No product-specific override UI, live carrier checks, shipping charges or checkout blocking are added. PIN codes are sent to the existing public postal provider when not locally cached; no customer identity is sent.

## Verification

Changed PHP files syntax checked; actual Laravel, Blade, database and provider tests must be run locally because Composer dependencies and PDO database drivers are missing in the review environment. Test exact PIN, prefix restriction, shop override, invalid PIN, postal outage and reseeding. Check 143001 on a product detail page; the estimate depends on seller pickup PIN and configured rules. Confirm no stale browser cache after patch.
