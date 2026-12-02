# Phase 1 Update 5 — Admin, Vendor and Storefront UI

Baseline: resources(2).zip plus cumulative Update 4. Use the incremental ZIP if Update 4 is installed; use the cumulative ZIP otherwise. Extract at Laravel project root after backing up. No migrations or new environment variables for Update 5. Cumulative ZIP includes earlier migrations; run `php artisan migrate` if those have not been applied.

## Changes
- Shared CSS for primary green (#4f7a5e), hover (#41654d), semantic status colors, primary/soft/outline buttons, form focus, pagination, page title spacing, cards, table headers, badges, modals, SweetAlert, empty states and dark theme tokens. Existing theme and page-specific controls remain. More than 50 legacy templates receive explicit empty-state styling.
- Top bar search now lists only same-origin pages already rendered by the permission-aware sidebar; no new data access. Ctrl/Cmd+K, search input and result keyboard navigation. Does not search database records.
- Horizontal table scroll areas receive keyboard focus if overflowing. Skip-to-content links and labeled controls.
- Order list: current-page checkbox selection, indeterminate select-all state, text export of selected order numbers only. No new bulk mutation actions.
- Analytics: discovery, variant/specification, cart, order and review column groups; all metrics available. No server query changes. Six legacy admin analytics links moved below headings, not a replacement of all their charts.
- Payment filters have labels and reset; standard page-heading partial on payment and checkout attempts. Existing payment data, permissions and actions unchanged.
- Shared loader excludes known receipt, statement and export links and file extensions; progress remains estimated. Duplicate tooltip setup removed. Flash toasts queued rather than shown simultaneously. Footer uses app branding instead of template placeholder links.
- Storefront: shared green accents, responsive navigation with progressive enhancement, account navigation active state, flash/validation styling, responsive cart layout and totals, product-card wrapping. Checkout calculations, payment controls and address workflows unchanged.

## Installation
```
cd /d H:\laravel\laravel-ecommerce-core
php artisan optimize:clear
php artisan view:clear
php artisan view:cache
php artisan app:audit-routes
php artisan test
```
If installing cumulative updates for the first time, also install Dompdf (`composer require dompdf/dompdf` if missing), apply `php artisan migrate` and follow the earlier release READMEs. Do not reset the database. Hard refresh with Ctrl+F5.

## Verification
- Node syntax checks on the three UI scripts and inline order-selection script.
- CSS top-level parsing and baseline/changed-file scope checks.
- Three offline Chromium fixture checks: primary button color, horizontal-scroll keyboard focus, analytics column filter/empty state colspan. Normal browser navigation was blocked, and the offline fixture timed out before later checks. No full Laravel rendered-page tests. Composer vendor directory and PDO database drivers unavailable.
- The storefront still uses the existing Tailwind CDN script; local asset compilation, network performance and complete page-specific visual regression are pending. No claim of full dark mode, full mobile compatibility or deploy readiness.

## Local manual smoke tests
1. Login as Admin and Vendor, check all sidebar sections, search from Ctrl+K and mobile search, verify only allowed pages are returned.
2. Check tables, filters, select-all and download selected order references, pagination, action dropdowns and modals (including approval, cancellation, delete and validation errors).
3. Verify loading strip on navigation, AJAX, failed responses, form submission and back/forward; download CSV and PDF without stuck progress.
4. Compare light/dark mode at 320, 375, 768 and 1280px, focus indicators, keyboard navigation and error states. Check older page-specific styles and dialogs.
5. Check home/catalog, product details, cart, registered and guest checkout, login/reset/verification, order details, wishlist/compare and notification menu. Check prices, coupons, payment choices and stock remain unchanged.
6. On engagement analytics switch all metric groups, ensure headers/data align and filter/pagination still work. Check all legacy analytics pages.

Update 6: security/performance; Update 7: deployment and final regression. Prior live settlement, tax, mail and database blockers remain. Stripe, PayPal and new refund functionality remain Phase 2.
