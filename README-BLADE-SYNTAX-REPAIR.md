# Blade syntax repair
Apply after all previous storefront and admin lock-screen updates. Back up changed views first.
This patch normalizes inline @php expressions into explicit @php ... @endphp blocks, including the permissions, users and roles tables. Mixing inline and block PHP can cause Blade to swallow a loop opener while compiling, leaving an orphan @empty or @endforeach. No framework files or database changes.

Run: php artisan optimize:clear, then php artisan view:cache, then use the provided CMD audit command in the chat to lint compiled views. Restart artisan serve. Test admin permissions, users, roles, lock/unlock and storefront.
Validation: every converted PHP expression was linted independently; full Blade compilation requires your installed Laravel dependencies.
