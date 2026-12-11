# Update 6 — regression fixes and verification

Baseline: STOREFRONT_SINGLE_BADGE_INSTAGRAM_FOOTER_README.zip with final Update 2 and Updates 3, 4 and 5 layered in that order. Install after Update 5; back up any locally modified files first. This is an incremental patch, not a full source archive. No migrations or database reset.

## Fixes
- Close a stale compact-table drawer if its opening record or column control is removed during refresh; reopen a row to see its fresh information.
- Legacy AJAX form mutations that succeed but have their refresh interrupted now recover automatically instead of silently keeping an outdated list. The mutation is not retried.
- Admin/vendor product lists request uncached JSON, reject invalid table/pagination payloads and fall back to current-page reload; avoid duplicate browser history entries for unchanged URLs.
- Update asset versions and repair outdated isolated loader fixtures. Add three AJAX protocol regression tests.

## Checks actually run
- PHP 8.4.24 syntax lint: 534 PHP files under app, routes, tests, config, database and bootstrap passed.
- Node 22 syntax check: 55 shared panel and update-specific JavaScript files passed; four modified JavaScript files rechecked.
- Node isolated tests: 9 passed, 0 failed (6 loader tests and 3 AJAX tests). These use mocks, not authenticated browser or database sessions.
- Laravel runtime, Blade compilation, route audit, PHPUnit, real browser integration and production readiness are NOT verified here: Composer and Laravel vendor dependencies are unavailable. PHP lint is not Blade lint.

## Local verification (Windows CMD)
Run in project root on a development or staging copy. Use the existing configured database; do not run migrate:fresh or seed production.

    php artisan optimize:clear
    php artisan view:cache
    php artisan app:audit-routes
    node --test tests/browser/panel-loader.test.cjs tests/browser/panel-ajax-refresh.test.cjs

Run PHPUnit only in an isolated test environment, with dependencies installed, pdo_sqlite enabled and phpunit.xml configured to use the in-memory SQLite database. Inspect test settings and any external services before running.

    php artisan test

If all pass, start your development server and Ctrl+F5. Use test-mode gateways only. Inspect browser Network and Console, confirm each mutation is sent once, and compare displayed data to a fresh read. If a mutation fails, do not blindly repeat it.

## Manual acceptance checklist (not executed here)
- Admin and vendor login/authorization; different vendors must not access each other's records.
- Users, roles, permissions, categories, brands, colors, sizes, attributes: search, filters, pagination, individual/bulk mutations, fresh rows and accurate notices.
- Products: create/edit with images and variants, approvals, bulk status/delete, reserved-stock restrictions, fresh counts and current filters.
- Vendors: registration, document accept/reject and notes, accept all, approval, suspension, policy and profile changes; verify vendor notifications.
- Inventory and orders: stock adjustments, movement history, tracking, status changes, permitted access, fresh data.
- CMS, settings and builder: save, validation, menu and homepage preview, publish, media uploads, newsletter/delivery rules.
- AJAX: invalid input, forbidden actions, expired sessions, failed refresh after successful mutation, duplicate clicks, rapid filters, browser Back, drawer close/reopen, mobile layout.
- Storefront: navigation/search, selected variants, cart, guest/registered checkout, test Razorpay success/failure/webhooks, order confirmation, stock, invoices and email.
- Run existing app:check-phase1 on staging; verify queue/scheduler, mail, backups and production security configuration. Existing Phase 1 release restrictions (including live payout/refund and multi-shop checkout restrictions) remain unchanged.

The project must not be represented as fully tested or production-ready until these checks are completed.
