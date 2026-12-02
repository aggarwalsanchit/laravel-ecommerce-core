# Native PHP background services — 12C

No Docker or local permanent worker required. Apply after 12B. No schema or application changes. The examples are not installed automatically.

## Existing scheduler (routes/console.php)

| Command | Frequency | Overlap lock expiry (minutes) |
|---|---|---:|
| payments:maintain-razorpay --expire | hourly | 120 |
| payments:reconcile-subscriptions | hourly | 120 |
| payments:sync-recurring | hourly | 120 |
| payments:sync-subscription-refunds | hourly | 120 |
| notifications:subscription-expiry | daily | 120 |
| notifications:prune-read | daily | 120 |
| notifications:deliver-emails | every minute | 10 |

The email outbox is processed directly by the scheduled command, not by queue:work. The worker is for separately queued Laravel jobs. Keep both concepts separate. Existing outbox claims, retry limits and ambiguous-delivery handling are unchanged. A scheduler lock expiry is not a process timeout; long-running tasks may delay other tasks. Monitor durations and do not blindly clear locks.

## Before deployment

Use PHP CLI matching the web PHP version; verify `php -v`, `php -m`, `php artisan migrate:status`, `php artisan schedule:list`. Existing migrations create jobs, failed_jobs, cache and cache_locks tables. Use CACHE_STORE=database, QUEUE_CONNECTION=database, DB_QUEUE_RETRY_AFTER=120. Worker timeout 60 seconds is below retry_after; inspect any future job-specific timeouts and keep them below retry_after too. Linux pcntl is needed for worker timeout enforcement. Confirm PHP CLI and provider process limits. Use a dedicated non-root application user, private writable log/lock directory and persistent database. Keep logs rotated and outside public webroot. Do not expose credentials or job payloads.

## Shared hosting

Use deployment/cron.example as a template. In cPanel enter the schedule and command separately. Confirm actual PHP binary (often provider-specific), paths and cron frequency. Run scheduler once per minute where supported; a five-minute minimum delays minute tasks and can miss hourly/daily due times if not aligned. Confirm scheduled tasks actually execute. The optional queue drain uses flock to prevent overlapping worker processes on one host; requires flock and a provider allowing long-running CLI jobs. --max-time=50 is checked between jobs, not a hard wall-clock limit. Do not force-kill an active payment or mail job. If cron/CLI is too restricted, choose a suitable host. Never expose an unauthenticated web URL to trigger Artisan.

## VPS

Install Supervisor using your OS package manager. Copy deployment/marketplace-worker.conf.example into its configuration directory after editing paths, user and log location. Run `sudo supervisorctl reread`, `sudo supervisorctl update`, `sudo supervisorctl status marketplace-worker`. Use the scheduler cron entry separately under the application user. Do not run the optional shared-hosting queue drain simultaneously. On deployment run `php artisan queue:restart` after code/config updates; Supervisor restarts the worker. Verify it returns to running. Use a single scheduler host for now; multiple hosts require explicit distributed coordination. Keep cache database shared by scheduler and worker.

## Local manual checks (Windows CMD)

```
php artisan schedule:list
php artisan queue:failed
php artisan notifications:deliver-emails
```

The delivery command can send real mail if enabled; use MAIL_MAILER=log with test recipients only. For payment checks use Razorpay test credentials and `php artisan payments:review-abandoned` (read-only without --sync). Do not run payment maintenance casually: --expire can cancel eligible orders and restore stock. No need to start a permanent worker locally.

## Monitoring and recovery

Review scheduler output, worker logs and `php artisan queue:failed`. Inspect individual failed job and its side effects before `php artisan queue:retry UUID`; never retry all payment or email jobs blindly. Outbox failures are separate from failed_jobs: review existing admin notification delivery history, check provider acceptance before retry, and investigate stale sending records. Do not reset them automatically. Review unresolved gateway orders using payments:review-abandoned; do not cancel gateway-started orders automatically. Confirm actual delivery, test-mode payment reconciliation, scheduler timing and worker restart on hosting. No live provider, cron or Supervisor runtime has been tested in this package.


## Update 12D — Storage and backup readiness
See STORAGE_BACKUP_DEPLOYMENT.md and deployment/backup.sh.example / mysql-backup.cnf.example. Existing public/private/verification disks retained. Native Linux backup template covers MySQL and storage/app, with checksums and private destination; offsite encryption, coordinated snapshot, retention, restore drills and server hardening require operator setup. No application or schema changes. No live backup or restore verified. Existing pending tasks remain open.


## Update 12E — Phase 1 handoff
Native PHP deployment documentation delivery complete; runtime acceptance remains open. See FINAL_PHASE1_CHECKLIST.md and PHASE2_IMPLEMENTATION_PLAN.md. No application changes, migrations, live deployment or tests executed in this documentation update. Existing pending items remain open; no Docker required.
