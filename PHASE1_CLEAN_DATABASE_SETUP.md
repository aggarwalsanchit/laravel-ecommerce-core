# Phase 1 — Clean database installation

This changed-files patch is intended to be applied after the Phase 1 stabilization update. It does not replace migrations or delete data.

## Default database seed

`php artisan db:seed` calls `SystemDataSeeder`, which initializes admin/vendor permissions and roles, countries/states, business types, standard colors, website settings and CMS page defaults. It does not create demo admin accounts, vendors, shops, customers, catalog categories, brands, sizes, products, orders, discounts, banners or reviews. Existing demo seeders remain available for explicit local testing; some require prerequisite catalog data. Migrations still create necessary system records such as payment preferences and built-in storefront badge definitions.

Roles already present for either guard are preserved instead of resynchronizing their permission assignments. New permission definitions may be added, but existing roles do not automatically receive them. Existing countries/states, website settings, CMS page content and business type slugs are preserved. Incomplete location data causes an explicit error rather than destructive reimport. City SQL is not imported because current address forms accept city text. Run seeders in a controlled maintenance window, not concurrently.

## Fresh local database (destructive)

Back up your database and check the active `.env` database name. Use only if you intend to erase all existing records and start over:

```cmd
php artisan optimize:clear
php artisan migrate:fresh --seed
php artisan app:create-initial-admin
php artisan app:audit-routes
php artisan view:cache
php artisan app:check-phase1
```

The initial administrator command prompts for a name, email and password (at least 16 characters). It refuses to create another administrator if any already exists. There is no default password.

## Existing database (non-destructive)

```cmd
php artisan migrate
php artisan db:seed
```

This does not remove any previously seeded demo data. Do not run `migrate:fresh` on a database you intend to keep. Use a new empty database for a clean installation if preserving the old one.

## New production database

After configuring the application, database, mail and backups, use `php artisan migrate --force`, `php artisan db:seed --force`, and `php artisan app:create-initial-admin` on the new database. Do not run demo seeders or migrate:fresh in production. Existing test-only payment restrictions remain unchanged.

## Before first product and public launch

Create at least one approved primary category in admin before adding products. Brand is optional. Standard colors are preseeded; create additional colors, sizes and attributes only as needed. Existing color records are preserved by HEX code or slug. Configure actual store name, contact information, logos, payment and shipping settings, menus and homepage sections. Review/publish real policies from CMS; the existing policy drafts are not launch-ready. Add FAQ entries as needed. Website defaults use INR and Asia/Kolkata, no invented contact or tracking details. The default settings seeder does not overwrite existing settings.

## Validation

All five included PHP files passed `php -l`. Full Laravel seeding and runtime tests were not executed here because the uploaded source lacks installed Composer dependencies and a connected database. Verify on a separate local database before resetting any existing installation.
