# Operations

Day-to-day running of the site on your own hosting.

## What runs, and what keeps it running

| Part | What it does | What keeps it running |
| --- | --- | --- |
| Web site and admin | PHP application served by your host | Your hosting plan |
| Database | MySQL / MariaDB | Your hosting plan |
| Background work | Sends notification emails, consultation reminders, clean-up | **One cron job every minute** running `php artisan schedule:run` ([INSTALL-CPANEL](INSTALL-CPANEL.md) step 8) |
| Uploaded files | Photos, brochures, documents | `storage/app/public` (back it up) |

With `QUEUE_FROM_SCHEDULER=true` (the shared-hosting setting) that one cron line also sends the queued emails. On a server where you can run a permanent process, set it to `false` and keep `php artisan queue:work --tries=3` running under a process manager instead.

## What the scheduler does

| Task | When |
| --- | --- |
| Send queued emails (`queue-drain`) | every minute (only with `QUEUE_FROM_SCHEDULER=true`) |
| Consultation reminders (`consultation-reminders`) | every 15 minutes |
| Delete old inbox entries (`prune-notifications`) | daily |
| Delete old failed jobs (`prune-failed-jobs`) | daily |

## Routine checks

| How often | Check |
| --- | --- |
| Daily | Look at **Inbox** and **Leads** and answer the people who wrote or booked |
| Weekly | Open the public site on a phone; send **Send a test** from the Email server card; confirm the last backup exists |
| Monthly | Update the release if a new one is offered ([UPGRADE](UPGRADE.md)); read `storage/logs/laravel.log` for repeated errors |
| Quarterly | Restore a backup into a second database and compare row counts ([BACKUP-RESTORE](BACKUP-RESTORE.md)); renew anything expiring (domain, hosting, certificate if not automatic) |

## Logs

`storage/logs/laravel.log` in File Manager. Newest entries are at the bottom. If it grows huge, rename it; the site makes a new one.

## If emails stop arriving
1. **Leads → Notification settings → Email server → Send a test.** It sends immediately and shows the mail server's own error. A failure here is a mailbox/SMTP setting problem.
2. If the test works but real notices do not arrive, the cron job is not running ([TROUBLESHOOTING](TROUBLESHOOTING.md)).
3. Check the **Inbox**: every event is stored there even when its email is switched off or failing.

## Maintenance mode
`php artisan down` shows a "back soon" page; `php artisan up` brings the site back. Use it while updating.

## Local development

```sh
cp .env.example .env
composer install && php artisan key:generate
# create a MySQL database and user and put them in .env (DB_*)
php artisan migrate --seed
pnpm install && pnpm build
php artisan serve
php artisan queue:listen        # second terminal: sends notification emails
```

Before sharing any change: `php artisan test && vendor/bin/pint --test && pnpm build`. The tests use an in-memory SQLite database and need no MySQL.

ImageMagick (`magick`) is optional: when it is missing, or the host forbids starting programs, images are resized with PHP's GD library instead.

## The original maintainer's deployment files
`.lunova.yml`, `.lunova/` and `.github/workflows/lunova-deploy.yml` belong to the original maintainer's own hosting and do nothing for you (the workflow only runs in that repository). You can delete them from your copy. `.github/workflows/ci.yml` (checks) and `release.yml` (builds the package on a version tag) work in any copy.
