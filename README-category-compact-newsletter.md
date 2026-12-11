# Category promotional tiles, compact actions and Instagram sharing
Install over the previous dynamic homepage collections and sharing updates. Back up before replacing files. Original template CSS is unchanged.

1. Extract to the Laravel root.
2. In routes/web.php, outside groups, ensure this statement exists exactly once:
   require __DIR__.'/storefront-newsletter.php';
   The included route file already defines the three named endpoints. Do not duplicate the include. If using a custom routes setup, verify the names first.
3. Run php artisan migrate (only pending migrations, including the earlier newsletter table if not already installed), php artisan optimize:clear, php artisan view:cache, php artisan route:list --name=frontend.storefront.newsletter, php artisan app:audit-routes. Hard refresh.
4. Admin > Storefront Builder > Homepage > Add Section > Categories > Three Category Promotional Cards — Fashion 1. Choose up to three categories in Choose specific items, set item limit to 3, preview and save. The existing category images and links are used; no fake category data. This design deliberately has no visible heading, matching the reference. The heading field remains for compatibility. The section uses existing global spacing.
5. Compact cards use 32px circles, 16px icons and top tooltips. Desktop hover replaces the price line with actions, smaller screens retain both. Existing actions remain; no direct add-to-cart action is introduced.
6. Instagram opens the native share chooser where supported; otherwise it copies the link for manual sharing in Instagram. No unsupported direct Instagram web share API is used. Analytics records native or copy attempts, not completed Instagram shares. A localhost product link is not public.
7. Newsletter requires working mail configuration and the earlier newsletter migration. Route registration fixes the missing-route warning; test confirmation/unsubscribe with a real test inbox. If the warning persists, verify route:list and route cache.
