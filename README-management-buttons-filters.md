# Shared admin/vendor button and filter design
Apply after the previous patches. Replace the two files at their exact relative paths. The stylesheet is based on admin-filter-action-visual-update-v2, restoring its admin table fixes rather than using the older bulk-only stylesheet. Both guards use the same management layout.

Run php artisan optimize:clear, php artisan view:cache, then Ctrl+F5. No migrations.

Regular Bootstrap buttons share the original raised offset outline; semantic colors and disabled behavior remain. Filter dropdown buttons and standard GET/filter-ID selects share the Users filter appearance. Native select menus retain platform behavior. Custom widgets and nonstandard controls may require individual browser verification. No storefront assets changed.
