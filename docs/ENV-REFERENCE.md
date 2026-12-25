# `.env` reference

The `.env` file sits in the application folder and is **never** published or committed. `.env.example` is the template. Values with spaces need quotes.

| Key | Set it to | Notes |
| --- | --- | --- |
| `APP_NAME` | `"Royal Housing BD"` | Used in emails and page titles when no site name is set in the admin. |
| `APP_ENV` | `production` | `local` shows demo data and detailed errors. |
| `APP_KEY` | generated | **Create once with `php artisan key:generate --force`. Never change or lose it:** the saved email-server password and login cookies are encrypted with it. Back it up with the database. |
| `APP_DEBUG` | `false` | `true` shows technical errors to visitors: only ever on a private test copy. |
| `APP_URL` | `https://your-domain.com` | Exact address, no trailing slash. Used in emails, sitemap, share pictures and the Google sign-in return address. |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | your email and a strong password (10+ characters) | Read only by `php artisan db:seed --force` to create the first admin. Remove the password from the file afterwards. |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE` | `en` | The site offers English and Bangla; visitors switch with the language button. |
| `LOG_CHANNEL`, `LOG_LEVEL` | `stack`, `error` | Logs go to `storage/logs/`. |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST`, `DB_PORT` | `localhost` or `127.0.0.1`, `3306` | cPanel databases are almost always on `localhost`. |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | from MySQL Databases | cPanel prefixes both names with your account name. |
| `SESSION_DRIVER` | `database` | Keep. Logins are stored in the `sessions` table. |
| `SESSION_LIFETIME` | `120` | Minutes of inactivity before sign-in expires. |
| `CACHE_STORE` | `database` | Keep. |
| `QUEUE_CONNECTION` | `database` | Keep. Emails wait in the `jobs` table. |
| `QUEUE_FROM_SCHEDULER` | `true` on shared hosting | The one cron line also sends queued emails. Leave `false` only if you run a permanent `queue:work` process. |
| `FILESYSTEM_DISK` | `local` | Uploads are stored in `storage/app/public`. |
| `PUBLIC_PATH` | e.g. `/home/<cpuser>/public_html` | **Only for Layout B** (web root outside the application folder). Do not run `php artisan config:cache` when this is set. |
| `TRUSTED_PROXIES` | `*` behind Cloudflare/a proxy, otherwise leave | Lets the site see the visitor's real address and HTTPS. |
| `MAIL_MAILER` | `log` | Leave as is. The **email server is set in the admin panel** (Leads → Notification settings → Email server); these `MAIL_*` keys are only the fallback when nothing is saved there. |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_*` | optional fallback | Used only if the admin panel has no email server enabled. |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | from your Google Cloud OAuth client | Enables "Continue with Google". Blank hides it. |
| `GOOGLE_REDIRECT_URI` | blank (defaults to `APP_URL/auth/google/callback`) | Register exactly this address in Google Cloud Console. |
| `SMS_DRIVER` | `log` | No SMS provider is connected; see [HANDOVER](HANDOVER.md). |
| `VITE_APP_NAME` | `"${APP_NAME}"` | Build-time only; ignored by the ready-made package. |
| `AWS_*`, `REDIS_*`, `MEMCACHED_HOST`, `BROADCAST_CONNECTION` | leave | Not used by this site. |

After changing `.env`, no restart is needed on PHP-FPM/CGI hosting; if you ever ran `php artisan config:cache`, run `php artisan config:clear` first.
