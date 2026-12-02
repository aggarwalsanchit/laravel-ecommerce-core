# Phase 1 loader and remaining stabilization update

Base: user-uploaded database.zip, overlaid with phase1_consolidated_stabilization.zip and phase1_orders_demo_design_backup.zip. Apply those earlier updates first if not installed. Full replacement files only; no private files or .env. No migration, database reset, Composer install or NPM build is needed for this patch. Back up source first; check local modifications before overwriting. No Docker or permanent local workers.

## Install on Windows CMD

```cmd
cd /d H:\laravel\laravel-ecommerce-core
php artisan optimize:clear
php artisan app:check-health
php artisan app:audit-routes
php artisan view:cache
php artisan route:cache
php artisan optimize:clear
php artisan test
node --test tests/browser/panel-loader.test.cjs
```
Hard refresh both panels (Ctrl+F5). Run earlier demo seeder only if not already seeded. Do not reseed or migrate:fresh for this patch.

## Loader behavior
- Shared management layouts including auth. Centered Boron-compatible spinner and text; non-blocking overlay; 160 ms delay to avoid flicker. Native same-origin link/form navigation, async XHR (including jQuery AJAX), fetch until response promise settles; overlapping requests tracked independently. Initial document load release, pagehide/back-forward reset, fail-safe visibility timeout (initial 15 seconds, navigation 30 seconds, async 120 seconds). Timeout hides indicator only; never cancels or repeats requests. Cross-origin requests, new tabs, anchors, Bootstrap toggles and download links/forms excluded. Download completion is not reliably observable for native navigation. Streaming fetch body consumption is not tracked after response headers; use explicit begin/end when needed. Programmatic location changes that bypass link/submit events can call `window.PanelLoader.navigation()` before navigation. Custom async tasks can use `const finish=window.PanelLoader.begin(); try { await task(); } finally { finish(); }`. For a quiet background XHR/fetch use same-origin request header `X-Panel-Loader: off`; mark nonnavigating/download element `data-panel-loader="off"`. Does not disable buttons globally or guarantee duplicate submission prevention. Existing storefront unchanged. No external JS library added. 
- Added CSRF meta in shared head; escaped flash alert JS literals. Existing Bootstrap theme assets retained.

## Product and design fixes
- Admin/vendor Products index returns JSON for AJAX requests (table, pagination, statistics), normal view otherwise. Stock dropdown alias and low/out-of-stock mapping, validated sort allowlist, fixed vendor action URL using named route, delegated status/select handlers after AJAX replacement, cancelled superseded searches, safe Blade JS values, consistent stats selectors and missing admin counters. Kept permissions/tenant filters, added permission visibility to listing actions. Main image/category eager loaded; aggregated page analytics in bounded query; product listing currency label INR. Existing pricing engine unchanged. Added verified vendor low-stock CSV route, scoped to vendor shop with view/export permissions; escaped spreadsheet formula-like text in both admin/vendor low-stock CSV. Existing unrelated exports not audited. 
- Corrected unmatched closing divs in product lists/details/analytics and several vendor request/detail pages; aligned selected list headers and customer listing with product-table classes, without redesigning specialized forms or analytics. Full visual consistency requires browser review.
- Fixed unused admin AttributeValueController index view and ordering reference. Legacy vendor controller references remain unregistered and untouched; not newly exposed.
- SQL backups excluded in .gitignore. Previous demo seeder, backup button, order menus, notification and security code retained.

## Bounded maintenance
`php artisan payments:maintain-razorpay --limit=20` runs real reconciliation when enabled; `--expire` additionally performs existing eligible unstarted expiry. Existing hourly schedule still passes --expire. The limit is per category (pending, settled/refund, unstarted); soft 30s budget per category, max 60 rows attempted per default invocation. One record can exceed soft deadline due to gateway response/refund pagination. Shared cache lock and cursor rotation advance past errors to avoid repeatedly starving later IDs. Errors remain visible; clearing cache resets progress. Use database/file/other persistent cache with atomic locks in production, shared across nodes if applicable. No changes to financial transaction logic or automatic recovery of ambiguous gateway order creation. Do not run with live credentials until release blockers reviewed.

## Verification and remaining blockers
Six non-Blade PHP replacement files linted successfully using available PHP 8.4 CLI. Node JS syntax and six isolated mocked-loader tests passed. Real Chromium smoke test could not navigate because environment policy blocked both localhost and mocked URL; included as optional local test. No actual Laravel/Blade compilation, MySQL runtime, gateway/SMTP, demo seed, browser page rendering or backup restore performed. Project archive did not include installed vendor dependencies; available PHP lacks required extensions and project PHP version. No full security certification.

Still open: verify all Phase 1 application workflows on local server, especially admin/vendor permission/tenant boundaries and registration, cart checkout/concurrency, coupon and stock restoration, guest access, exchange recovery/reporting, production seeding and backup restore, SMTP delivery, all-page visual review, dependency audits and build. Lost remote Razorpay references and late payment recovery remain unresolved; keep live payment disabled until resolved. Full product/tier/discount price consistency and remaining legacy vendor references require follow-up. Advanced Phase 2 modules unchanged. Do not confuse static fixes with acceptance.
