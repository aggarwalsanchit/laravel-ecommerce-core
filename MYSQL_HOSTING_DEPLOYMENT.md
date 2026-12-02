# 12B — Native hosting and persistent MySQL

Choose native PHP hosting with PHP 8.5, required extensions, SSH/Artisan access, cron, HTTPS, persistent storage and a public-only document root. Prefer included MySQL for simplicity; external MySQL requires outbound connectivity, provider CA and sufficient connection limits. No provider plan or free-tier permanence is guaranteed. Use separate databases and credentials per portfolio project. Render is not the selected native PHP deployment target. No Docker required.

## Database configuration
Create an empty database and dedicated user via the provider. Use InnoDB and utf8mb4. Restrict network access to the application host where possible. Use the existing DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD variables; remove conflicting DB_URL or DB_SOCKET values. For external MySQL, install the provider CA outside public and set MYSQL_ATTR_SSL_CA to its absolute readable path. Keep server certificate verification enabled; verify provider hostname and CA requirements with the provider. Never disable verification to fix connection errors. The existing PDO configuration already accepts this CA variable. The diagnostic checks negotiated encryption, not independent certificate identity verification.

```sh
php artisan config:clear
php artisan app:check-database --require-tls
php artisan migrate:status
php artisan migrate --force
php artisan migrate:status
```
For a trusted local socket or same-host database only, omit --require-tls if encryption is not configured. Take a backup before migrations on any existing database. A fresh database may report no migration table before migrate. Never use migrate:fresh on production.

## First installation only
Keep site private during initialization. On a newly migrated empty database, run the following individually, after reviewing their contents. Do not run DatabaseSeeder or AdminSeeder in production (default password). Role seeders can overwrite role permissions; do not rerun casually.

```sh
php artisan db:seed --class=PermissionTableSeeder --force
php artisan db:seed --class=RoleTableSeeder --force
php artisan db:seed --class=VendorRoleSeeder --force
php artisan app:create-initial-admin
```
The interactive command requires an empty admins table and existing admin super_admin role. It does not print the password. Run only from a trusted terminal, once, with no concurrent administrative provisioning. It uses the existing Admin hashed password cast. For initial country/state import, inspect countries/states/cities and all referencing tables first; only on a fresh empty installation run CountryStateCitySeeder explicitly (it truncates all three tables, imports countries and states only). BusinessTypeSeeder, CategorySeeder and CmsPageSeeder may be run individually after inspection on a fresh installation. Do not publish unreviewed legal policies. Existing installations must use reviewed incremental data migrations instead of reseeding. Rotate any imported demo credentials before exposure.

## Health and verification
Existing /up is a framework health endpoint, not proof of database connectivity. Run the CLI diagnostic privately; do not expose database errors or credentials publicly. Verify sessions, cache and queue tables via migrations, and test login and checkout with test payments. Back up database and media separately; test restoration. No hosting account, live database, Laravel runtime or TLS connection was available for this package. PHP syntax and archive checks only. Queue/cron and storage follow in 12C/12D.


## Update 12C — Native background services
See BACKGROUND_SERVICES_DEPLOYMENT.md and deployment/cron.example / marketplace-worker.conf.example. Existing scheduler and outbox retained; optional bounded shared-host queue drain or VPS Supervisor worker, not both. Database queue retry_after 120 seconds in production example, worker timeout 60 seconds. No local permanent workers, application changes or migrations. Provider cron, worker runtime and delivery verification pending. Review failed jobs individually; never blindly retry ambiguous payments or emails.


## Update 12D — Storage and backup readiness
See STORAGE_BACKUP_DEPLOYMENT.md and deployment/backup.sh.example / mysql-backup.cnf.example. Existing public/private/verification disks retained. Native Linux backup template covers MySQL and storage/app, with checksums and private destination; offsite encryption, coordinated snapshot, retention, restore drills and server hardening require operator setup. No application or schema changes. No live backup or restore verified. Existing pending tasks remain open.


## Update 12E — Phase 1 handoff
Native PHP deployment documentation delivery complete; runtime acceptance remains open. See FINAL_PHASE1_CHECKLIST.md and PHASE2_IMPLEMENTATION_PLAN.md. No application changes, migrations, live deployment or tests executed in this documentation update. Existing pending items remain open; no Docker required.
