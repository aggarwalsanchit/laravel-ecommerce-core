# Consolidated update for config(1).zip — partial

This patch merges the earlier engagement/SEO update into the newly supplied source and replaces static dashboards with live order counts, status breakdown and recorded net INR payments. It is not a complete marketplace or production-ready release.

Back up the project and database. Extract over the project root, preserving .env and existing storage. Run composer install if dependencies are missing, then php artisan optimize:clear, php artisan migrate, php artisan permission:cache-reset, php artisan view:cache, php artisan app:audit-routes. Test in development. Do not run migrate:fresh on a database you want to keep.

Analytics: /admin/engagement and /marketplace/analytics. Admin requires view_reports; vendor requires view_analytics and verified shop. Dashboard vendor metrics require view_orders and verified shop. Share counts are attempts, not confirmed posts. Native sharing cannot identify destination apps. Order-line events are not paid sales or unit counts. Existing wishlist counts are live; historical events begin after installation. Dashboard payment amounts reflect recorded paid_amount less refunded_amount, not bank settlement. WebP requires GD support. Existing upload validation rules and image references need testing.

Audit: 256 original source PHP files passed php -l. All 12 changed non-Blade PHP files passed php -l. No Laravel runtime tests: vendor/autoload.php absent and no Composer executable available in the inspection environment. Existing tests are example tests. No database migration or Blade compilation was executed here.

Outstanding: persistent guest cart and checkout, verified Razorpay payment and subscription lifecycle, stock reservations and restoration, refunds, commission snapshots and settlements, notifications, complete SEO (sitemap/structured data/all image alt tags), configurable upload settings, complete sidebar, detailed referral and conversion analytics, remaining placeholder routes, sales report and payout corrections, authorization and concurrency tests. Do not deploy as production-ready.
