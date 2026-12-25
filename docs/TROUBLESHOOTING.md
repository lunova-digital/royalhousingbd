# Troubleshooting

Always look first in `storage/logs/laravel.log` (File Manager) for the newest error, and make sure `APP_DEBUG=false` on the live site.

| Symptom | Likely cause | Fix |
| --- | --- | --- |
| White page / "500 Server Error" on every page | `storage/` or `bootstrap/cache/` not writable, a missing `APP_KEY`, or wrong PHP version | Fix permissions (755/775), run `php artisan key:generate --force`, select PHP 8.3 |
| "No application encryption key has been specified" | `APP_KEY` empty | `php artisan key:generate --force` |
| Page loads but no images, or images 404 | The `storage` link is missing or points to the wrong folder | [INSTALL-CPANEL](INSTALL-CPANEL.md) step 6 (with Layout B check `PUBLIC_PATH`) |
| Styles missing, page looks plain | `public/build` was not copied to the web root (Layout B), or `APP_URL` is wrong | Copy the whole `public/` folder contents; fix `APP_URL` (https, exact domain) |
| `SQLSTATE … Access denied` or `Connection refused` | Wrong `DB_*` values | Re-check name, user and password in MySQL Databases; the user must be added to the database with all privileges |
| `SQLSTATE … Base table or view not found` | `database.sql` not imported, or imported into another database | Import into the database named in `.env` |
| The admin shows "unauthenticated" or logs out at once | `APP_URL` is `http` while the site is `https` (cookies), or cookies for another domain | Set `APP_URL=https://…`, clear browser cookies |
| Emails never arrive | The email server is not saved/enabled, or the cron job is not running | **Leads → Notification settings → Email server:** **Send a test** shows the real error. Then check the cron job (below) |
| Test email works but booking emails do not | The scheduler is not running, so queued emails wait | Add/repair the cron line ([INSTALL-CPANEL](INSTALL-CPANEL.md) step 8). The `jobs` table should empty within a minute |
| Test email: "Connection could not be established" | Wrong host/port/encryption, or the host blocks outgoing SMTP | Use the mailbox's own server (`mail.your-domain.com`), port 465/SSL or 587/TLS; ask the host if outgoing port is blocked |
| Test email: "Authentication failed" | Wrong user (use the full email address) or password | Re-enter the password (leaving the box empty keeps the old one) |
| Photo upload fails | `upload_max_filesize`/`post_max_size` too small, or `storage/app/public` not writable | Raise the limits (`.user.ini`), fix permissions |
| Photos upload but stay large | ImageMagick is absent; the PHP GD fallback is used (normal) | Nothing to do; GD must have JPEG and WebP |
| "Continue with Google" fails | The return address is not registered, or the client ID/secret is missing | Register `https://your-domain/auth/google/callback` in Google Cloud Console; set both keys |
| Consultation reminders not sent | Scheduler not running | Cron line |
| After an update the site is blank | Old cached files | `php artisan optimize:clear`; check `storage/logs` |
| `php artisan` says "Class … not found" | The `vendor/` folder is incomplete (upload interrupted) | Re-upload and extract the package |

## Is the cron job running?
Add a temporary cron `* * * * * /usr/local/bin/php /home/<cpuser>/royalhousingbd/artisan schedule:list >> /home/<cpuser>/cron-test.txt 2>&1`, wait two minutes, read the file, then delete the job and the file. It should list `queue-drain` and `consultation-reminders`.

## When to ask for help
Send: the time the problem happened, the page address, the last 30 lines of `storage/logs/laravel.log` (remove any password you see), and what you changed last.
