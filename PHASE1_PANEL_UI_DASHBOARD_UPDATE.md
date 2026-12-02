# Panel UI and dashboard update

Latest uploaded source: `.env.zip`. This is a replacement-file patch, not a complete project. No private documents, logs, .env, database exports, fonts, installed dependencies, or uploaded data are distributed.


## Panel UI and dashboard stabilization (latest source: `.env.zip`)
- Shared management overlay now uses a 90% dark background and standalone white CSS spinner. The incoming loader starts before the sidebar is parsed and waits for DOM and Tabler font readiness (12-second fail-safe); navigation shows immediately and back/forward-cache restoration clears it. AJAX remains non-blocking with request accounting and timeout. Downloads and automatic notification GET polling are excluded.
- Preload the exact local Tabler WOFF2 URL; keep normal Laravel navigation and existing theme styles; no SPA or new dependency. Local bundled jQuery and local SweetAlert replace duplicate external scripts. Stable asset URLs allow browser caching; a full HTML navigation still occurs. Loader CSS/JS version query updated to v=2.
- Added missing Products-style headers on 23 pages; all 174 direct management layout pages have a heading. Corrected 196 literal unsupported Tabler icon occurrences in 87 Blade files; 32 plain hover listing tables standardized; backend Bootstrap pagination; specialized detail tables intentionally retained. Removed rendered sample-only Boron links pointing to absent static HTML; kept actual application links. Corrected shared header/guard routing, flag paths, default avatar and stale authentication logo paths.
- Both dashboards use live database metrics, recent tables, order/payment status, 30-day order-created and net-recorded-payment graphs; vendor data is scoped to its shop and only available to verified shops with module permissions. Admin metrics honor relevant permissions; customer data only for super admin. Net payments are not profits, cash-flow timing, or withdrawable funds. Replacement credit is not counted as a new purchase.
- Verification: 369 PHP syntax passes, Node syntax passes, 6 isolated loader tests pass, static literal asset/icon/include checks pass. No installed Laravel vendor directory/live DB/browser integration; runtime testing remains pending. Three legacy unused controller view references and their namespace/schema inconsistencies remain documented; no financial recovery logic changed.
- Install: extract into project root; `php artisan optimize:clear`, `php artisan app:audit-routes`, `php artisan view:cache`, `php artisan optimize:clear`, `php artisan test`; optionally `node --test tests/Browser/panel-loader.test.cjs`. No migration, reseed, new dependencies, build, or env change for this patch. Hard refresh once (Ctrl+F5).

### Manual acceptance
1. Log in as Super Admin and a verified demo vendor in separate tabs. Confirm dashboard navigation and logo links stay in their own panels.
2. Open Products, Orders, Exchanges, FAQ and reports. During navigation confirm the dark overlay is visible, and disappears with the icon font ready. In DevTools Network, check that `icons.min.css` and `tabler-icons.woff2?v3.4.0` return 200 or cached/304 responses with no 404, mixed-origin, or CORS errors. With DevTools Disable cache unchecked, test ordinary navigation rather than hard reload.
3. Test rapid AJAX searches, cancelled requests, network failure, browser back/forward, and opening a modal, dropdown, and database backup/download. Downloads are intentionally not covered by the global overlay. Confirm notification polling does not flash the overlay.
4. Test dashboard as a full admin, restricted admin, verified owner, restricted staff and pending vendor. Compare counts against actual orders and catalog. Confirm other-shop data is absent. Graphs use order creation dates and current recorded paid less refunded amounts, not gateway settlement dates. Product stock metric is parent-product level, not a full variant inventory report. No-account orders can include orders whose customer was deleted.
5. Test mobile sidebar, light/dark modes and representative listing/detail/forms visually. Specialized tables (e.g. detail and refund summaries) retain compact or bordered layout where appropriate.

### Still open before real transactions
- Browser layout and Laravel/Blade compilation, MySQL runtime and concurrency tests.
- Lost Razorpay references, late capture recovery and payment integration acceptance; no new automatic financial recovery was added.
- Pricing consistency, checkout and cancellation/exchange workflow, actual backup restore, mail transport, security/dependency audits.
- Unregistered legacy references: VendorAttributeValueController -> admin.pages.attributes.values.index; VendorManagementController -> admin.vendors.index/show. Both files declare the Admin namespace despite residing in Vendor; these are not referenced by the current route files. Do not expose these old controllers without review.
- Native PHP hosting only; preserve current environment and DB.
