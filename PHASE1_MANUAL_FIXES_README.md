# Phase 1 manual testing fixes

Copy all folders over your existing project. Keep .env, database, and storage uploads. Run php artisan optimize:clear, php artisan migrate, php artisan storage:link, php artisan view:cache, php artisan app:audit-routes, php artisan optimize:clear. Restart local server and hard refresh. Do not reset the database.

New document review fields default existing and new uploads to pending; previously verified shops remain verified. Individual document review is separate from the existing shop approval policy (no retroactive suspension). Re-upload resets review status. Rejection requires notes.

Admin users use normal GET form filtering instead of the former AJAX-only implementation. Bell opening and notification-page opening mark current actor's notifications read. Shop readiness only applies to pending shops; verified shops show Approved. Country Choices dropdown uses a wider no-wrap list. Shop branding uses explicit public asset URLs; local files and storage link must exist.

If logos still fail, verify APP_URL matches browser URL, public/storage points at storage/app/public, and the file actually exists under storage/app/public/shop/logos. Do not delete uploads. Missing files must be restored or re-uploaded.

PHP syntax and notification JavaScript syntax passed. Laravel database/browser testing not performed in this environment.
