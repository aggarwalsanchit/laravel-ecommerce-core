#!/usr/bin/env bash
# Run as application user from the project root. No database writes except framework caches.
set -euo pipefail
[[ -f artisan && -f composer.lock && -f vendor/autoload.php ]]
php artisan optimize:clear
php artisan app:audit-routes
php artisan app:check-health
php artisan app:check-security
php artisan app:check-phase1
php artisan app:check-deployment
php artisan schedule:list
php artisan view:cache
php artisan config:cache
php artisan app:check-deployment
printf '%s\n' 'Configuration checks passed. Manual staging and deployment smoke checks are still required.'
