# Published storefront policies (local/test)
Extract at project root over the previous policy update. Back up database and modified files.

```
php install-storefront-policy-menu.php
php artisan db:seed --class=StorefrontMarketplacePolicySeeder
php artisan optimize:clear
php artisan view:cache
php artisan app:audit-routes
```

This creates or publishes the 12 canonical CMS pages in a local/testing environment. Existing custom text and published content are preserved. Earlier known stock drafts are replaced with detailed policy text. Existing CMS routes and admin authorization remain unchanged. The new menu points to the existing CMS editor. View links now open the Ochaka storefront. Newsletter links are underlined and independent of the checkbox. The default footer uses published policy links; custom navigation remains intact and additional policies can be selected in Storefront Menu. Unpublishing/deleting a policy disables the corresponding public link by design.

Production: review legal operator identity, registered address, grievance/privacy contacts, actual timelines and payment/return terms before publishing in CMS. Seeder refuses production. This text is not a certification of legal compliance. No new migration required. PHP syntax and ZIP checked; Laravel database/browser tests not run.
