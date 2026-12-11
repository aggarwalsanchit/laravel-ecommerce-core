# Management AJAX and asset cleanup — incremental update
Apply after all prior management patches, including discount search/bulk actions and payment drawer Blade syntax fix. Back up changed files first. Extract at the Laravel project root, preserving paths.

Run `php artisan optimize:clear`, `php artisan view:cache`, and `php artisan app:audit-routes`. Hard refresh (Ctrl+F5). No migration.

## Scope
- Opt-in AJAX list refresh for Discounts, Customers, Orders, Payment Transactions and CMS index, with search, filter and pagination where the corresponding controls exist.
- Admin discount bulk activation/deactivation/deletion and single delete; admin customer status changes. Existing backend rules are retained. Other mutation workflows remain as before.
- Shared notifications, request errors, CSRF, confirmation and duplicate submission handling for opted-in actions. No automatic mutation retry.
- 92 static CSS blocks and 2 static JS blocks extracted; new shared and page-specific JS is external. 122 dynamic inline script blocks were retained deliberately because they require Blade data conversion or other review. See AJAX-ASSET-AUDIT.json. Inline event attributes and dynamic styles are not fully migrated.
- Compact table, drawer, sidebar and existing shared design assets are retained. Replacing a list clears its current selection; filters and page URL remain.

## Verify locally
Test the five opted-in lists, including combined filters, pagination and back/forward. Test discount single/bulk actions, customer status changes, permission denials, invalid data, double clicks, session expiry, empty lists and drawer reopening after list refresh. Test order reference download. Verify existing page-specific scripts and extracted CSS on admin/vendor screens. Test using local fixture data, not live payment records. PHP syntax, JS syntax, CSS top-level parsing and ZIP integrity checked; Laravel/browser integration has not been run. If a workflow fails, restore the affected files from your backup.
