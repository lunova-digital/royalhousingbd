# Backups and restoring

## What must be backed up

| What | Where | How often |
| --- | --- | --- |
| The database | MySQL database | Daily |
| Uploaded files | `storage/app/public/` | Daily (or weekly if rarely changed) |
| `.env` | application folder | After every change; it holds `APP_KEY` and passwords |

The code is not part of the backup: it is always in the repository and in the release package.

**`APP_KEY` is part of every backup.** Without it the saved email-server password cannot be read (you enter it again) and everyone is signed out.

## Taking a backup

**With a terminal:** from the application folder run `scripts/export-data.sh ~/backups/$(date +%F)`. It writes `database.sql`, `uploads.tar.gz` and `SHA256SUMS`. Download them off the server.

**cPanel without a terminal:** *Backup Wizard* → *Download a MySQL Database Backup* and *Download a Home Directory Backup*, or *JetBackup* if your host has it. Also download `.env`.

**Automatic:** cPanel → Cron Jobs → a daily job running `scripts/export-data.sh /home/<cpuser>/backups/daily`, plus `find /home/<cpuser>/backups/daily -mtime +14 -delete`. Copy the folder off the server regularly (a backup on the same server is not a backup).

## Restoring (or moving to another host)

1. Create an **empty** database and user on the target (see [INSTALL-CPANEL](INSTALL-CPANEL.md) step 1) and put the same release version of the application in place.
2. Import `database.sql` (phpMyAdmin → Import, or `mysql -u … -p … < database.sql`).
3. Extract `uploads.tar.gz` into `storage/app/`.
4. Restore `.env` (same `APP_KEY`), fix the `DB_*` values and `APP_URL`.
5. `php artisan storage:link` if the link is missing. Check the pages.

A full backup includes the admin account, so you can sign in with your usual password. A *delivery* pack (made with `--delivery`) does not; run `php artisan db:seed --force` to create the admin.

## Proving a backup works (do this once, then each quarter)

1. Restore the files into a **second** empty database.
2. Compare the row counts of every table with the live database (`select count(*)`), at least `listings`, `plots`, `members`, `consultations`, `settings`.
3. Write the date and result in [QUALITY](QUALITY.md) or your own log.

A rehearsal of this on the delivery data is recorded in [QUALITY](QUALITY.md): 33 tables, all counts identical, content checksums identical.
