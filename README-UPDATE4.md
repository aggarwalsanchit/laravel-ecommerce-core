# Update 4 — Management asset cleanup

Install over the latest full source (STOREFRONT_SINGLE_BADGE_INSTAGRAM_FOOTER_README.zip), with final Update 2 and Update 3 applied. Extract into the project root. Back up existing files first.

- 37 script blocks extracted into separate page JS files; 4 empty script blocks removed.
- 152 server-generated configuration expressions moved to escaped JSON data attributes on external script tags. External scripts capture these attributes synchronously, retaining existing execution position and callbacks.
- 238 repeated icon inline styles replaced by three shared CSS utilities across 68 views. Existing page CSS remains intact.
- Seven executable inline scripts intentionally retained: five shared/AJAX partial scripts and two Razorpay initialization scripts. See UPDATE4-AUDIT.json. Other inline event handlers and dynamic/layout style attributes remain; the attribute counts in the audit are regex estimates, not a complete DOM audit.
- Original storefront, payment workflows, routes, controllers, and database schema not changed by this patch. No migrations or reseeding.

Run:
php artisan optimize:clear
php artisan view:clear
php artisan view:cache
php artisan app:audit-routes
Then hard refresh (Ctrl+F5).

Verification: node --check on 37 new JS files; PHP lint on 152 generated configuration expressions (not full Blade compilation); checked new asset references; ZIP integrity. No authenticated Laravel/browser testing in this environment.

Test admin/vendor login, profile edit and country/state selection, staff edit and list filters, discount creation/edit, analytics charts with and without records, and vendor list/review. Check browser console and Network tab for JS failures. Check AJAX partials and payments remain unchanged. If applying against newer local customizations, merge affected templates rather than overwrite blindly.
