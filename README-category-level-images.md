# Homepage category levels and category images

Install over the previous Footer Configuration & Category Fix and Fashion-Only Catalog Seeders. Back up your project and database. Extract into the Laravel project root, replacing the listed files. No migration is required.

Windows CMD:

```cmd
php artisan db:seed --class=CategorySeeder
php artisan optimize:clear
php artisan view:clear
php artisan view:cache
php artisan app:audit-routes
```

CategorySeeder now invokes StorefrontCategoryImageSeeder automatically in local/testing. To repair images alone after the fashion category tree already exists:

```cmd
php artisan db:seed --class=StorefrontCategoryImageSeeder
```

If `public/storage` is missing, run `php artisan storage:link` (do not delete a physical storage directory containing user uploads). Refresh with Ctrl+F5. Seed imagery is intended for local/testing only; 30 square WebP images are included, adapted from the existing demo assets and original stylized accessory illustrations. Working main category images are preserved. Missing/inactive category paths are reported and not created by the image-only seeder. Original template CSS/SCSS is unchanged. All category images use the public storage disk. Confirm the disk is configured correctly and accessible to the storefront.

Open `/admin/storefront-layout`, edit the Featured categories section, choose the Category level and optionally select specific categories (Ctrl/Command-click to select several). Save or use draft preview. Level 1 = root (database level 0); Level 2 = children; Level 3 = grandchildren; Level 4 = leaf categories in the fashion seed. All levels lets you mix categories. With no manual selection, active approved categories at the selected level appear automatically up to the item limit. With a selection, the intersection of that level and those selected active categories appears; changing the level removes out-of-level selections from the picker. Previous selections remain compatible by defaulting to All levels if the old configuration had selected IDs. Three Category Promotional Cards retains its cap of 3. Other layouts retain their existing limit up to 24. Category links use existing shop filtering.

The shared image resolver checks main, thumbnail and banner files and uses the existing placeholder if none exist. No categories, products or orders are deleted. No original custom image is overwritten if its main file exists. If storage files are inaccessible over HTTP despite existing on disk, fix the public symlink or disk URL. Full Laravel runtime and visual testing are needed locally; PHP and JS syntax checks were performed.
