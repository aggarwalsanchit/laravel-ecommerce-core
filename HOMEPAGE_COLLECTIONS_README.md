# Ochaka homepage collections — incremental update

Install over `storefront-tabbed-product-collection.zip` and existing storefront updates. Back up the project and database. Extract this ZIP into the Laravel project root. The ZIP deliberately does not replace `routes/web.php`, since your earlier checkout/reviews/stock-alert patches changed that file.

## Enable newsletter routes (one-time)
At the END of `routes/web.php` (outside all route groups, inside PHP), add this line once:

```php
require __DIR__.'/storefront-newsletter.php';
```

Then run from Windows CMD:

```cmd
php artisan migrate
php artisan optimize:clear
php artisan view:clear
php artisan view:cache
php artisan app:audit-routes
php artisan route:list --name=frontend.storefront.newsletter
```

Do not reset or reseed the database. Refresh with Ctrl+F5.

## Homepage builder
Open `/admin/storefront-layout` as super admin. Add and reorder sections, choose designs visually, edit settings, Preview draft and Save. The five new homepage sections are Multi-Column Product Collections, Compact Product List Grid, Interactive Shoppable Lookbook, Lookbook Banner with Product Collection, and Newsletter Subscription Banner. Choose Dark Multi-Column Footer — Car Auto in the existing Footer design selector. Six cropped screenshots supplied by the user are included in the design cards (not public homepage banners).

- Every existing product content type and each tab/column has an independent source and filters. Choose multiple categories (descendants included), brands, colors, sizes, catalog attribute values and specific products. Selections within one filter type are OR; different types are AND. Attribute values of different attributes are AND. Colors and sizes must match one variant. Use Ctrl/Cmd-click to select/deselect. Select no filter for all eligible records. Manual source requires selecting products. Existing directory/banner/Instagram sections support specific item selection, or leave blank to keep previous behavior.
- Newest first = actual product creation date. Existing featured-and-latest source preserved. Trending = unique view journeys in 30 days. Best Seller = quantities from paid delivered non-refunded orders (exchanges excluded); Most Ordered = distinct qualifying orders. Best Value = largest catalog markdown percentage; On Sale = actual catalog compare-price markdown, not every coupon. Featured Picks = admin curated list; Featured Products = product flag. Subscription source uses existing paid priority subscriptions. No fake ranks or fallback products when filters return no matches. Product counts 1–24; up to 12 tabs or 6 collection groups; 24 homepage sections max. If you configure an unusually large number of filters, check PHP max_input_vars before saving. Existing catalog and database records stay unchanged. Group results are resolved independently before limiting.
- The new compact layouts use original card classes plus additive responsive CSS. Their action links use existing wishlist/compare/quick-view handling; lookbook buttons open product selection instead of adding an unspecified variant. Grid layouts are responsive, not exact Swiper clones. Compact cards use category name and current actual price. View All links forward supported shop filters; custom attributes, manual product IDs and some rank criteria are not yet supported by the shop-page filter endpoint, so those links may show a broader list. The existing standard product layouts preserve their current View All behavior.
- For lookbooks, create/upload a banner in the existing Homepage Banners management page. Select an active banner in the section. Banner selection is subject to existing banner start/end dates. For interactive hotspots, select products and enter one line per marker in `product_id,x_percent,y_percent` format, e.g. `42,50,35`. Product IDs appear in the selection list. Only products in the section can have a hotspot. Position markers for the selected image; use matching mobile image composition. Hotspots open existing quick view. There is no visual drag-to-place hotspot editor or bundle checkout in this release.
- Newsletter headline/subtitle/button are configurable. Do not advertise a coupon unless you have created an applicable discount. Newsletter subscription requires consent, email confirmation and a configured mailer. A signed confirmation/unsubscribe URL opens a confirmation page before changing state. Existing account/stock alert subscriptions are separate. The migration creates `storefront_newsletter_subscriptions`. No actual marketing campaign sender or admin mailing-list management UI is included. Confirmed active subscribers can be queried in that table using `confirmed_at IS NOT NULL AND unsubscribed_at IS NULL`. Footer contact and social data use existing Website Settings; policy links use existing published CMS pages. Footer navigation groups remain the template's fixed link layout. Only the Car Auto footer newsletter and the new standalone section are wired to this subscription endpoint. Other legacy newsletter forms remain as they were.

## Verification
Run view:cache and route audit locally. Preview each section desktop/mobile, test no filters and combined filters, separate same-source sections, empty results, view-all links, lookbook marker selection, newsletter opt-in/confirmation/unsubscribe, and footer on non-home pages. Verify existing tabs, cards, AJAX, timers and checkout still work. PHP syntax, Node syntax and ZIP checks are performed offline; no Laravel vendor dependencies/database/real browser runtime are available here. This update preserves original template CSS/SCSS and adds a new section-specific stylesheet. Do not treat it as pixel-perfect browser verified.
