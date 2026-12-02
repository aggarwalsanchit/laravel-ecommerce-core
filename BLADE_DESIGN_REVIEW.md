# Blade design review

Static inventory of 247 Blade files; backend literal table tags listed below. A nonmatching table is a review candidate, not necessarily a defect (detail/compact tables may intentionally differ). No browser rendering or Blade compilation was available. Order pages and four management report/refund pages were updated. Remaining specialized pages need visual review. Storefront design intentionally unchanged.

| File | Tables | Nonmatching product-list classes |
|---|---:|---:|
| `resources/views/admin/pages/activity-logs/index.blade.php` | 1 | 1 |
| `resources/views/admin/pages/activity-logs/show.blade.php` | 1 | 1 |
| `resources/views/admin/pages/attribute-groups/analytics.blade.php` | 1 | 1 |
| `resources/views/admin/pages/attribute-groups/partials/groups-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/attribute-groups/show.blade.php` | 2 | 2 |
| `resources/views/admin/pages/attributes/analytics.blade.php` | 2 | 2 |
| `resources/views/admin/pages/attributes/create.blade.php` | 1 | 1 |
| `resources/views/admin/pages/attributes/edit.blade.php` | 1 | 1 |
| `resources/views/admin/pages/attributes/partials/attributes-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/attributes/request-details.blade.php` | 3 | 3 |
| `resources/views/admin/pages/attributes/requests.blade.php` | 1 | 1 |
| `resources/views/admin/pages/attributes/show.blade.php` | 2 | 2 |
| `resources/views/admin/pages/attributes/value-request-details.blade.php` | 2 | 2 |
| `resources/views/admin/pages/attributes/value-requests.blade.php` | 1 | 1 |
| `resources/views/admin/pages/attributes/values.blade.php` | 1 | 1 |
| `resources/views/admin/pages/brands/analytics.blade.php` | 4 | 4 |
| `resources/views/admin/pages/brands/partials/brands-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/brands/request-details.blade.php` | 1 | 1 |
| `resources/views/admin/pages/brands/requests.blade.php` | 1 | 1 |
| `resources/views/admin/pages/brands/show.blade.php` | 2 | 2 |
| `resources/views/admin/pages/categories/analytics.blade.php` | 5 | 5 |
| `resources/views/admin/pages/categories/partials/categories-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/categories/request-details.blade.php` | 1 | 1 |
| `resources/views/admin/pages/categories/requests.blade.php` | 1 | 1 |
| `resources/views/admin/pages/categories/show.blade.php` | 1 | 1 |
| `resources/views/admin/pages/colors/analytics.blade.php` | 4 | 4 |
| `resources/views/admin/pages/colors/partials/colors-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/colors/request-details.blade.php` | 1 | 1 |
| `resources/views/admin/pages/colors/requests.blade.php` | 1 | 1 |
| `resources/views/admin/pages/colors/show.blade.php` | 2 | 2 |
| `resources/views/admin/pages/customers/index.blade.php` | 1 | 1 |
| `resources/views/admin/pages/customers/reviews.blade.php` | 1 | 0 |
| `resources/views/admin/pages/discounts/index.blade.php` | 1 | 0 |
| `resources/views/admin/pages/permissions/partials/permissions-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/permissions/show.blade.php` | 1 | 1 |
| `resources/views/admin/pages/products/analytics.blade.php` | 4 | 4 |
| `resources/views/admin/pages/products/create.blade.php` | 2 | 2 |
| `resources/views/admin/pages/products/edit.blade.php` | 2 | 2 |
| `resources/views/admin/pages/products/partials/products-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/products/show.blade.php` | 3 | 3 |
| `resources/views/admin/pages/profile/index.blade.php` | 1 | 1 |
| `resources/views/admin/pages/roles/partials/roles-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/roles/show.blade.php` | 2 | 2 |
| `resources/views/admin/pages/sizes/analytics.blade.php` | 3 | 3 |
| `resources/views/admin/pages/sizes/partials/sizes-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/sizes/request-details.blade.php` | 2 | 2 |
| `resources/views/admin/pages/sizes/requests.blade.php` | 1 | 1 |
| `resources/views/admin/pages/sizes/show.blade.php` | 3 | 3 |
| `resources/views/admin/pages/users/partials/users-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/users/show.blade.php` | 1 | 1 |
| `resources/views/admin/pages/vendors/partials/staff-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/vendors/partials/vendors-table.blade.php` | 1 | 0 |
| `resources/views/admin/pages/vendors/show.blade.php` | 10 | 10 |
| `resources/views/management/orders/index.blade.php` | 1 | 0 |
| `resources/views/management/orders/show.blade.php` | 1 | 0 |
| `resources/views/management/pages/banner-index.blade.php` | 1 | 0 |
| `resources/views/management/pages/billing.blade.php` | 2 | 0 |
| `resources/views/management/pages/cms-enquiries.blade.php` | 1 | 0 |
| `resources/views/management/pages/cms-faqs.blade.php` | 1 | 0 |
| `resources/views/management/pages/cms-index.blade.php` | 1 | 0 |
| `resources/views/management/pages/engagement.blade.php` | 2 | 0 |
| `resources/views/management/pages/exchange-detail.blade.php` | 1 | 0 |
| `resources/views/management/pages/exchange-products.blade.php` | 1 | 0 |
| `resources/views/management/pages/exchanges.blade.php` | 1 | 0 |
| `resources/views/management/pages/homepage-features.blade.php` | 2 | 0 |
| `resources/views/management/pages/homepage-sections.blade.php` | 1 | 0 |
| `resources/views/management/pages/inventory.blade.php` | 2 | 0 |
| `resources/views/management/pages/notification-deliveries.blade.php` | 1 | 0 |
| `resources/views/management/pages/notification-preferences.blade.php` | 1 | 0 |
| `resources/views/management/pages/notifications.blade.php` | 1 | 0 |
| `resources/views/management/pages/payment-settings.blade.php` | 1 | 0 |
| `resources/views/management/pages/payments.blade.php` | 1 | 0 |
| `resources/views/management/pages/product-questions.blade.php` | 1 | 0 |
| `resources/views/management/pages/refunds.blade.php` | 1 | 0 |
| `resources/views/management/pages/request-audit.blade.php` | 1 | 0 |
| `resources/views/management/pages/shop-coupons.blade.php` | 1 | 0 |
| `resources/views/management/pages/shop-gateway.blade.php` | 1 | 0 |
| `resources/views/management/pages/shop-payout-snapshots.blade.php` | 1 | 0 |
| `resources/views/management/pages/shop-product-report.blade.php` | 1 | 0 |
| `resources/views/management/pages/shop-sales-report.blade.php` | 1 | 0 |
| `resources/views/marketplace/pages/activity-logs/index.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/activity-logs/show.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/attributes/analytics.blade.php` | 1 | 0 |
| `resources/views/marketplace/pages/attributes/my-requests.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/attributes/my-value-requests.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/attributes/request-details.blade.php` | 2 | 2 |
| `resources/views/marketplace/pages/attributes/request.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/attributes/show.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/attributes/value-request-details.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/brands/analytics.blade.php` | 4 | 0 |
| `resources/views/marketplace/pages/brands/my-requests.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/brands/request-details.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/brands/show.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/categories/analytics.blade.php` | 4 | 0 |
| `resources/views/marketplace/pages/categories/my-requests.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/categories/request-details.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/categories/show.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/colors/analytics.blade.php` | 3 | 0 |
| `resources/views/marketplace/pages/colors/my-requests.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/colors/request-details.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/colors/show.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/discounts/index.blade.php` | 1 | 0 |
| `resources/views/marketplace/pages/permissions/partials/permissions-table.blade.php` | 1 | 0 |
| `resources/views/marketplace/pages/permissions/show.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/products/analytics.blade.php` | 4 | 4 |
| `resources/views/marketplace/pages/products/create.blade.php` | 2 | 2 |
| `resources/views/marketplace/pages/products/edit.blade.php` | 2 | 2 |
| `resources/views/marketplace/pages/products/partials/products-table.blade.php` | 1 | 0 |
| `resources/views/marketplace/pages/products/show.blade.php` | 3 | 3 |
| `resources/views/marketplace/pages/profile/index.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/roles/partials/roles-table.blade.php` | 1 | 0 |
| `resources/views/marketplace/pages/roles/show.blade.php` | 2 | 2 |
| `resources/views/marketplace/pages/sizes/analytics.blade.php` | 3 | 0 |
| `resources/views/marketplace/pages/sizes/my-requests.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/sizes/request-details.blade.php` | 2 | 2 |
| `resources/views/marketplace/pages/sizes/show.blade.php` | 2 | 2 |
| `resources/views/marketplace/pages/staff/partials/staff-table.blade.php` | 1 | 0 |
| `resources/views/marketplace/pages/staff/show.blade.php` | 1 | 1 |
| `resources/views/marketplace/pages/vendors/index.blade.php` | 1 | 0 |


## Phase 1 loader and final stabilization update

Follow-up: removed 324 unmatched closing DIV tags from literal table cells in 16 files. Standardized selected request/activity/customer list tables; product listing and analytics repaired. Browser rendering, responsive details/forms, conditional tag balance and all-page visual acceptance still pending. No claim of identical design across all views.


## Panel UI and dashboard stabilization (latest source: `.env.zip`)
- Shared management overlay now uses a 90% dark background and standalone white CSS spinner. The incoming loader starts before the sidebar is parsed and waits for DOM and Tabler font readiness (12-second fail-safe); navigation shows immediately and back/forward-cache restoration clears it. AJAX remains non-blocking with request accounting and timeout. Downloads and automatic notification GET polling are excluded.
- Preload the exact local Tabler WOFF2 URL; keep normal Laravel navigation and existing theme styles; no SPA or new dependency. Local bundled jQuery and local SweetAlert replace duplicate external scripts. Stable asset URLs allow browser caching; a full HTML navigation still occurs. Loader CSS/JS version query updated to v=2.
- Added missing Products-style headers on 23 pages; all 174 direct management layout pages have a heading. Corrected 196 literal unsupported Tabler icon occurrences in 87 Blade files; 32 plain hover listing tables standardized; backend Bootstrap pagination; specialized detail tables intentionally retained. Removed rendered sample-only Boron links pointing to absent static HTML; kept actual application links. Corrected shared header/guard routing, flag paths, default avatar and stale authentication logo paths.
- Both dashboards use live database metrics, recent tables, order/payment status, 30-day order-created and net-recorded-payment graphs; vendor data is scoped to its shop and only available to verified shops with module permissions. Admin metrics honor relevant permissions; customer data only for super admin. Net payments are not profits, cash-flow timing, or withdrawable funds. Replacement credit is not counted as a new purchase.
- Verification: 369 PHP syntax passes, Node syntax passes, 6 isolated loader tests pass, static literal asset/icon/include checks pass. No installed Laravel vendor directory/live DB/browser integration; runtime testing remains pending. Three legacy unused controller view references and their namespace/schema inconsistencies remain documented; no financial recovery logic changed.
- Install: extract into project root; `php artisan optimize:clear`, `php artisan app:audit-routes`, `php artisan view:cache`, `php artisan optimize:clear`, `php artisan test`; optionally `node --test tests/Browser/panel-loader.test.cjs`. No migration, reseed, new dependencies, build, or env change for this patch. Hard refresh once (Ctrl+F5).
