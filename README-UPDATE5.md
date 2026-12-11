# Update 5 — targeted management performance patch
Apply after Update 4. Back up the four changed files, extract at project root, clear Laravel caches and hard-refresh. No database changes.

- Compact tables: batch DOM and resize work; unrelated page changes do not trigger full table scans. Only affected tables are reapplied; discovery still runs when tables are inserted or removed. ResizeObserver ignores height-only changes.
- Row action icons: rescan affected tables rather than all tables on every DOM update.
- AJAX live search: abort an older list request immediately when new input arrives, instead of allowing it to overwrite the input during debounce. Existing mutation refresh and navigation fallback are unchanged.
- Content-derived asset versions on modified scripts. Update 4 utility stylesheet and script ordering retained.

Run `php artisan optimize:clear`, `php artisan view:cache`, `php artisan app:audit-routes`, then Ctrl+F5. Test search typing rapidly, pagination, AJAX mutations, column preferences, drawers, mobile resize and icon-only actions. This is a targeted client-side optimization, not a complete production profiling or database tuning exercise. Remaining inline handlers and payment scripts are unchanged. No original storefront CSS/SCSS edits. No authenticated application tests or measured production speedup.
