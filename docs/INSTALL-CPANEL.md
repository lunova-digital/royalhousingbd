# Installing on cPanel shared hosting

This is the complete, step-by-step install of the **release package** (`royalhousingbd-<version>.zip`) with its **data pack** (`database.sql`, `uploads.tar.gz`). You do not need Composer, Node or any build step: the package already contains the finished site.

Allow about an hour the first time. Do every step in order and tick the check at the end of each.

## 0. What your hosting must have

| Need | Minimum | How to check in cPanel |
| --- | --- | --- |
| PHP | **8.3 or newer** | *Select PHP Version* or *MultiPHP Manager* |
| PHP extensions | `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd` (with **JPEG and WebP**), `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `session`, `tokenizer`, `xml` (optional but useful: `exif`, `zip`) | *Select PHP Version → Extensions* |
| PHP limits | `memory_limit` 256M, `upload_max_filesize` 32M, `post_max_size` 40M, `max_execution_time` 120 | *MultiPHP INI Editor*, or the `.user.ini` supplied in `deploy/cpanel/` |
| Database | MySQL 8 or MariaDB 10.6+ | *MySQL Databases* |
| Cron | One job every minute | *Cron Jobs* |
| HTTPS | A certificate for your domain (AutoSSL is fine) | *SSL/TLS Status* |
| Disk | At least 2 GB free | *Disk Usage* |
| Terminal | **Optional.** Every command below also works through a one-time cron job (see "Running a command without a terminal") | *Terminal* |

If a row cannot be met, stop and ask your hosting company before going on. Ask them these three things in one message: PHP 8.3 with the extensions above, a cron job every minute, and that `proc_open` may stay disabled (the site does not need it).

## 1. Create the database

1. cPanel → **MySQL Databases** → create a database (for example `cpuser_royal`).
2. Create a database user with a long random password. Write both down.
3. **Add the user to the database** and tick **ALL PRIVILEGES**.

*Check:* the database appears in phpMyAdmin and is empty.

## 2. Upload the application

1. cPanel → **File Manager** → your **home folder** (`/home/<cpuser>`), **not** `public_html`.
2. Upload `royalhousingbd-<version>.zip` and **Extract** it. You now have `/home/<cpuser>/royalhousingbd/`.
3. Check the checksum if you can (`sha256sum -c royalhousingbd-<version>.zip.sha256`); it proves the file was not damaged in transfer.
4. Delete the zip afterwards.

The application folder must stay **outside** the web root, so nobody can download `.env` or the code.

## 3. Point your domain at the site

Pick **one** layout.

### Layout A (preferred): the domain's document root is `…/royalhousingbd/public`
cPanel → **Domains** (or *Addon Domains* / *Subdomains*) → set the **document root** of your domain to `royalhousingbd/public`. Nothing else is needed.

### Layout B: the document root must stay `public_html`
1. Copy **everything inside** `royalhousingbd/public/` (including the hidden `.htaccess`) into `public_html/`.
2. Replace `public_html/index.php` with `royalhousingbd/deploy/cpanel/index.php`.
3. If your application folder is not called `royalhousingbd`, edit `APP_PATH` at the top of that `index.php`.
4. In step 5 you will also set `PUBLIC_PATH=/home/<cpuser>/public_html`.
5. Optional: copy `royalhousingbd/deploy/cpanel/.user.ini` to `public_html/` for the PHP limits.

*Check:* later (step 9) the home page loads.

## 4. Import the data

1. cPanel → **phpMyAdmin** → select your database → **Import** → choose `database.sql` → **Go**.
2. If phpMyAdmin refuses because of the file size, ask hosting support to raise the limit, or use a Terminal:
   `mysql -u <dbuser> -p <dbname> < database.sql`.
3. File Manager: upload `uploads.tar.gz` into `royalhousingbd/storage/app/` and **Extract** it. It creates `storage/app/public/` with all photos and documents.

*Check:* phpMyAdmin lists about 33 tables and the `listings` table has rows.

## 5. Configure `.env`

1. In File Manager, inside `royalhousingbd/`, **copy `.env.example` to `.env`** and edit it. Every key is explained in [ENV-REFERENCE](ENV-REFERENCE.md). The ones you must set:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=cpuser_royal
DB_USERNAME=cpuser_dbuser
DB_PASSWORD=<the database password>
QUEUE_FROM_SCHEDULER=true
ADMIN_EMAIL=<your email, used to sign in to the admin>
ADMIN_PASSWORD=<a strong first password, 10+ characters>
# Layout B only:
PUBLIC_PATH=/home/<cpuser>/public_html
```

2. **Create the application key** (one time, then never change it, see [SECURITY](SECURITY.md)): run `php artisan key:generate --force`.
3. Set the permissions: `storage/` and `bootstrap/cache/` (and everything inside) must be writable by the web user (folders 755, or 775 if your host needs it).

## 6. Link the uploaded files

The site serves photos from `/storage/…`. Create that link (one time): `php artisan storage:link`. With Layout B the link is created in `public_html` because of `PUBLIC_PATH`.

No terminal and no cron trick? In File Manager create a **symbolic link** named `storage` inside the web root that points to the absolute path `/home/<cpuser>/royalhousingbd/storage/app/public`.

## 7. Create your admin account

Run once: `php artisan db:seed --force`. (On a live site it refuses to run with an empty, default or short admin password and tells you so.) In production this creates the admin account from `ADMIN_EMAIL` / `ADMIN_PASSWORD` and adds any standard reference rows (locations, types) that are missing. Your listings and text stay as imported (the rehearsal compared the row counts before and after). The data pack contains **no** admin account, so this is how the first one appears.

Then **remove `ADMIN_PASSWORD` from `.env`** (replace it with any other text); after you have signed in and changed the password in the admin, `.env` should no longer hold a working password.

## 8. The cron job (this runs everything in the background)

cPanel → **Cron Jobs** → add one job, **every minute** (`* * * * *`):

```
/usr/local/bin/php /home/<cpuser>/royalhousingbd/artisan schedule:run >> /dev/null 2>&1
```

The PHP path differs between hosts. Typical alternatives: `/opt/cpanel/ea-php83/root/usr/bin/php` or `/usr/local/bin/ea-php83`. The *Select PHP Version* or *Cron Jobs* page of your host shows the right one.

With `QUEUE_FROM_SCHEDULER=true` this single job also sends all queued emails (consultation notices, reminders) and runs the daily clean-up. You do **not** need a separate queue worker.

## 9. Check that it works

Open these in a browser (replace the domain):

| Page | Expect |
| --- | --- |
| `https://your-domain.com/` | The home page, with images |
| `https://your-domain.com/projects` | The project list; open one |
| `https://your-domain.com/up` | A green "up" page |
| `https://your-domain.com/admin` | Redirects to the admin sign-in |

Sign in with `ADMIN_EMAIL` / the first password, **change the password** (account menu), then:

1. **Leads → Notification settings → Email server:** enter your mailbox's SMTP details and press **Send a test**. (cPanel mailbox: host `mail.your-domain.com`, port `465` with *SSL*, or `587` with *TLS*, user = the full email address.)
2. Make a test **consultation booking** on the public site. Within a minute the admin **Inbox** shows it and the notification email arrives.
3. Upload a photo in a listing and open it on the public site.

If anything is off, go to [TROUBLESHOOTING](TROUBLESHOOTING.md).

## Running a command without a terminal

If your host has no Terminal, add a **temporary cron job** that runs once and then delete it:

1. Cron Jobs → "Once per minute" → command: `/usr/local/bin/php /home/<cpuser>/royalhousingbd/artisan key:generate --force >> /home/<cpuser>/cron-output.txt 2>&1`
2. Wait two minutes, read `cron-output.txt` in File Manager, **delete the cron job and the output file**.
3. Do the same for `storage:link` and `db:seed --force`.

## What was tested

This exact procedure (zip, data pack, `.env`, the commands above and the one cron line) was rehearsed on a clean machine with PHP's `proc_open`, `exec` and `shell_exec` switched off and no ImageMagick, which is the typical shared-hosting situation. See [QUALITY](QUALITY.md).
