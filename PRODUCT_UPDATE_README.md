# Product form and brand seed update
Apply over the latest Phase 1 patches. Back up first. Copy included files into project root. No database reset.

Run: composer dump-autoload; php artisan optimize:clear; php artisan db:seed --class=BrandSeeder; php artisan db:seed --class=SizeSeeder (only if sizes are missing; existing size seeder updates records); php artisan view:cache; php artisan optimize:clear. Hard refresh both panels.

Test add/edit as admin and verified vendor: highlights, nested categories, brands, images (add/remove/main/alt), variants, tier pricing, required-field errors, create, reopen, edit. Verify vendor isolation and approval. Admin creation requires an active vendor belonging to a verified shop.

Brand seed includes 306 entries before deduplication. Existing brand data preserved; category associations added without detaching. Brand and Size registered after Category; existing ColorSeeder registration retained. No logos supplied.

Validation: four PHP source files linted; four JS blocks syntax checked with Blade placeholders. No Laravel runtime, database or browser tests executed.

resources/views/admin/pages/products/create.blade.php: JS syntax PASS (Blade placeholders substituted)
resources/views/admin/pages/products/edit.blade.php: JS syntax PASS (Blade placeholders substituted)
resources/views/marketplace/pages/products/create.blade.php: JS syntax PASS (Blade placeholders substituted)
resources/views/marketplace/pages/products/edit.blade.php: JS syntax PASS (Blade placeholders substituted)