# Tabbed Product Collection
Install over the previous storefront updates. Back up files and database first. Extract at Laravel root. No migration or seeding required.

Admin > Storefront Builder — Homepage (`/admin/storefront-layout`) > Add section > Content type: Tabbed Product Collection > Design: Ochaka — Tabbed Product Collection. Set heading (e.g. New Arrivals). Add/reorder/remove tabs, choose source, custom label and product count. Preview draft and save. Existing layouts are unchanged until saved.

Sources: Trending (distinct viewing journeys over past 30 days), Best Seller (existing delivered paid order ranking), On Sale (existing compare-price logic including in-stock variants), New Arrivals (existing featured/latest source), Featured Picks (existing homepage selections), Subscription Products (existing priority). Empty tabs are omitted. Up to 12 tabs per section and 24 products per tab, existing 24-section limit. Product grids use shared card and original Ochaka tab classes; responsive grid rather than slider. No category-specific/custom manual collections in this patch.

Run `php artisan optimize:clear`, `php artisan view:clear`, `php artisan view:cache`, `php artisan app:audit-routes`. Ctrl+F5. Test draft, save/reopen, multiple sections, tab switching and product card interactions. Runtime not tested here.
