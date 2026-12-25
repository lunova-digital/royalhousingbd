# Database and file access

Your site runs on a server operated by Lunova Digital. This page says what access you can have to **your own database and files**, how to get it, and what can go wrong.

## What you can have

| Access | What it is | How to get it |
| --- | --- | --- |
| **Database** | A MySQL user with **all privileges on your own database only** (`royalhousingbd`), not on the server or any other database. | Ask your hosting contact. The database listens on the server itself, so access is normally through an SSH tunnel they set up for you. |
| **Uploaded files** | The photos, brochures and avatars in the site's `storage/app/public` folder (served at `/storage`). | Ask your hosting contact for file transfer access to that folder, or for an archive of it. |
| **Code** | This repository and `royalhousingbd-android`. | Already yours. |

You do **not** get a login to the server itself. Deploying is done through GitHub, not by logging in ([OPERATIONS](OPERATIONS.md)).

## Risks you accept with full database access

With write access you can do things the admin panel never allows. In particular:

- **You can break the live website.** Editing or deleting rows in `settings`, `listings`, `masterplans`, `plots`, `users`, or running schema commands can take pages down or lose data with no undo.
- **You can lock yourself out.** Changing or deleting the admin row in `users` removes admin access.
- **Data is exposed to whoever has the credentials.** The database holds members' names, emails, phone numbers, password hashes, contact messages and consultation bookings. Treat the credentials like a bank password, share them with no one you would not trust with that data, and tell us to rotate them if they leak.
- **Migrations own the structure.** Changing tables by hand makes the next deploy's migrations fail or behave differently. Never alter table structure directly; change it through a migration in the code.
- **Backups are your responsibility before you act.** Take a dump first (see below). Lunova Digital does not undo changes made through your own database access.

Lunova Digital hosts the server and the deployment pipeline. It is **not responsible** for data loss, downtime or exposure that results from changes made, or credentials shared, through the access described here. If you want the safest setup, use only the admin panel and ask for a database export when you need one.

## Good practice

```sh
# Dump everything before any manual change
mysqldump --single-transaction -u <user> -p royalhousingbd > before-change-$(date +%F).sql

# Restore (this replaces the current data)
mysql -u <user> -p royalhousingbd < before-change-2026-01-01.sql
```

- Prefer a **read-only** user for reporting. Ask your hosting contact if you want one in addition.
- Do changes in a copy first: restore the dump to a local database and try the change there.
- Keep the credentials out of chat, email and git.

## Moving to your own server later

You can host the site elsewhere. You will need: this repository, a MySQL dump of the database, the uploads folder, the environment values (`.env.example` lists every key), PHP 8.3 with the extensions in `composer.json`, Node 22 with pnpm, ImageMagick, a queue worker and a scheduler ([ARCHITECTURE](ARCHITECTURE.md#background-work)). Run `php artisan migrate --force` after restoring.

## Requesting access

Ask your hosting contact for: *database access for site `royalhousingbd` (read-write or read-only), and file access to its uploads folder*. Say who will use it and from which address.
