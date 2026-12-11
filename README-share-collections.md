# Storefront share and collection correction
Apply over Dynamic Homepage Collections, consistent spacing, Instagram gap V2 and stock seller update. Back up local edits before extraction.
- Multi-column collections clamp each column to 4 in normalization, query, UI and rendering. Existing tabbed collections remain unchanged.
- Lookbook Banner with Product Collection no longer requires a selected banner; if none is active, use the first matching product image. A section with no eligible products still remains hidden. Interactive hotspot lookbooks still require a banner.
- Share dialog on shared product cards, detail page and Quick View; tracked share attempts via existing endpoint. Native share if supported, copy link otherwise. Social platforms require public deployed URLs and user login where applicable. Instagram/Snapchat do not offer generic direct web link posting; use native share or copy.
Run php artisan optimize:clear, php artisan view:cache, php artisan app:audit-routes. Hard refresh. Test AJAX product grid, Quick View, share buttons, and admin previews. No migration.
