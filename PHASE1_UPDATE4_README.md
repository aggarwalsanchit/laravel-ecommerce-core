# Phase 1 — Update 4: Advanced analytics (Part 7)

Base: original `resources(2).zip` with `phase1_update3_cumulative.zip` applied. The incremental ZIP assumes Update 3 is installed. The cumulative ZIP includes the preceding cumulative patch, not the entire project. Back up the project and database before applying. Existing refunds remain untouched; advanced refund analytics, Stripe, PayPal and shipping integrations remain Phase 2. No changes to the agreed test-only payment release restrictions or draft GST status.

## Installation (Windows CMD)

Stop queue/scheduler workers and put the application in maintenance mode before copying the patch. Make a database backup. Extract one ZIP into the existing project root. If applying cumulative and Dompdf is missing, install it with `composer require dompdf/dompdf` as in earlier updates.

```cmd
cd /d H:\laravel\laravel-ecommerce-core
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan permission:cache-reset
php artisan view:cache
php artisan app:audit-routes
php artisan test
php artisan analytics:aggregate --limit=10000
php artisan app:check-phase1
```

Bring the site out of maintenance mode (`php artisan up`) after the checks succeed. Start the scheduler (`php artisan schedule:work` locally) and queue worker (`php artisan queue:work`) again. The scheduler runs `analytics:aggregate --limit=2000` every five minutes without overlapping. Repeat the manual aggregate command until the pending count is zero, if desired; no need to reset or reseed. Check logs for failures. MySQL DDL is not fully transactional, so check the schema if a migration fails before retrying; do not blindly roll back/drop analytics tables.

## Database and event semantics

One migration: `2026_12_26_000001_extend_engagement_analytics.php`. It adds nullable quantity, integer paise amount, review score, anonymous journey UUID, and rollup completion marker to `product_engagement_events`, plus lookup indexes. It adds `shop_daily_engagement`, keyed by shop, date, dimension, dimension identity and event. It also extends existing `product_daily_analytics`, `brand_daily_analytics`, `category_analytics`, `color_analytics`, `size_analytics` and `attribute_analytics` with interaction counters. Existing product counts and attribute usage counts are unchanged. Existing global daily table increments continue on new activity, not on backfill. The existing legacy average rating fields are updated from new submissions (rounded running averages); the new dashboard derives exact averages from recorded scores and separately shows current approved ratings.

- Product click = activated product-card link; view = product detail GET, including refreshes. Browser interaction logging is best effort, rate limited, and CSRF protected. It is not bot-proof, guaranteed delivery or unique-person tracking.
- Variant change = change to the existing combined color/size dropdown; color and size changes only count when that dimension actually changes. Initial default selection is not a click. Product-level specifications are not purchasable custom variant choices; expanding an individual specification counts as `attribute_click` only for that row. Attribute page views/order association can overlap across values; legacy attribute rows with null value IDs represent attribute-level metrics.
- Cart adds/removals count actions; quantities count units. Updating quantity counts the absolute difference separately; unchanged quantity creates no event. Cart merges, checkout cart clearing and failed validation are not add/remove events.
- Review submissions and edits are separate. Submission averages include pending moderation; the current approved rating distribution is calculated directly from `product_ratings` and changes with moderation. Historical review events cannot be reconstructed exactly from the current review table.
- Order lines are placed order lines, including COD; amount is gross merchandise line amount in paise before coupons, shipping and refunds, not cash collected or net sales. Payment and settlement reports remain authoritative for finances.
- A conversion journey is a random UUID held in the existing customer session, also saved in encrypted prepaid checkout payloads so later callbacks use the initiating journey. The report counts each journey/product/shop once at each ordered stage: view, later cart addition, later order line. No login email, raw IP, payment secret or customer identity is stored in analytics. Does not stitch devices or sessions, does not infer journeys for older events or old prepaid attempts, and excludes stages outside the selected period. Review data and wishlist totals are current, not date filtered. Document the session analytics in the site's privacy notice and decide retention policy before production.

## Reports

Admin: `/admin/engagement`, optional Shop ID and 1–90 calendar days including today. Vendor: `/marketplace/analytics`, always restricted to authenticated vendor shop (cannot choose another shop). Product, category, brand, variant, color, size, attribute and sharing platform dimensions are available. The expanded report contains event totals, daily chart/table, ordered conversion funnel, approved star distribution, comparison ranking, 30-row paginated dimension breakdowns, known cart units and gross placed-order amounts. Existing admin dimension analytics pages link to the detailed report for users with `view_reports`. Existing page-specific charts and templates are not comprehensively redesigned in this update.

## Backfill and accuracy

Backfill reads the existing event table, not current catalog values. It writes only the new shop daily table. Each event is locked and its completion marker is committed with the rollup increments in one transaction. Re-running does not add the same event twice. Older events have no quantities, amounts, ratings or journey UUIDs: these remain unknown, and report quantities/amounts are labeled partial or unavailable. It does not reconstruct missing historical events, change existing legacy counters or infer past attributes/variants. Catalog dimensions with recorded IDs remain grouped across renames; attribute labels use the recorded text (renamed values can split). Aggregate reports may lag until the scheduler catches up; the page displays pending event count. Raw action totals and journey funnel read the underlying events. Multiple categories/attributes may overlap. Verify scalability on the real database before launch.

## Runtime verification checklist

1. Install migration and verify all six existing analytics tables retain their data. Open both analytics pages and all six admin catalog analytics pages; verify permissions and Blade rendering.
2. Click a product card; open detail, refresh once; verify click and view counts separately. Change only color, then only size, then both; verify each event and correct dimensions. Expand one specification; other attribute rows must not receive that click.
3. Add quantity 2; change to 5, then 3, then 3 again; remove row. Verify add actions=1, increase=1, decrease=1, removed=1, units added=5, units removed=5 (isolated test product). Verify no event for invalid cart input.
4. Save/remove wishlist, compare and share; test guest and registered checkout; verify ordered units and gross amount. Verify online reconciliation records same journey and duplicate capture does not create duplicate order-line events.
5. Submit a new eligible review, edit and moderate; verify submission vs edit and approved rating distribution. Test two shops sharing a brand/category; vendor scope must not leak other shop activity.
6. Run aggregation twice; compare counts; verify unknown old quantities remain unknown. Run concurrently in staging to test row locking and duplicate prevention. Check slow query plans, large catalog and concurrent checkouts; test browser keepalive and session behavior.
7. Run new `UpdateFourAnalyticsTest` and `EngagementRollupTest` (latter uses isolated in-memory SQLite), plus full application suite. PHP syntax and pure rule checks were executed here. Laravel dependencies and PHP PDO drivers are unavailable here, so integration tests, migration execution, actual Blade compilation and browser runtime checks remain unverified.

## Remaining

Update 5: comprehensive UI/UX consistency; Update 6: security and performance (including analytics load, retention, database query plans and concurrency); Update 7: deployment and runtime validation. Historical events absent from the raw log, historical quantities and historical journeys cannot be recovered by this patch. Full statutory GST, live payouts, safe shared-payment refund lifecycle and other previously stated live-commerce blockers remain open. Update 4 is a local/staging candidate, not production certification.
