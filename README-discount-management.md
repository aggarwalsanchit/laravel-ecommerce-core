# Admin discount search and bulk actions
Apply after admin-discount-product-count.zip and shared panel styling updates.
Uses existing admin.discounts.bulk-action endpoint, platform coupon scope and per-action permissions. Selection is limited to the current page. Search matches name, code and numeric ID. Status filters reflect enabled flag and date window (not redemption eligibility). Bulk activate/deactivate changes enabled status only; dates and pricing remain intact. Bulk deletion uses the existing backend behavior and is permanent; no new financial history safeguards are introduced.
Run php artisan optimize:clear, php artisan view:cache, php artisan app:audit-routes. No migration. Test on a development database.
