# Updating to a new version, and rolling back

A new version arrives as a new release package (`royalhousingbd-<new>.zip`) with a `CHANGELOG.md` entry. Read the changelog first: it says if a version needs anything beyond the steps below.

## Before you start
1. **Take a backup** ([BACKUP-RESTORE](BACKUP-RESTORE.md)): database, `storage/app/public`, `.env`.
2. Pick a quiet time. The site is unavailable for under a minute.

## Updating
1. Upload and extract the new zip **next to** the current folder (`royalhousingbd-new/`). Do not overwrite the running one.
2. Copy `.env` from the old folder into the new one.
3. Move the uploads: either copy `storage/app/public/` into the new folder, or (faster) make the new folder's `storage/app/public` a link to the old one.
4. Put the site in maintenance mode: `php artisan down` (in the old folder).
5. Run the database changes in the new folder: `php artisan migrate --force`. Migrations are additive and tested; they do not delete content.
6. Swap: rename `royalhousingbd` → `royalhousingbd-old` and `royalhousingbd-new` → `royalhousingbd`. With Layout B, copy the new `public/` contents into `public_html/` (keep your `index.php` from `deploy/cpanel/`).
7. `php artisan up`, `php artisan optimize:clear`, and open the pages in the check table of [INSTALL-CPANEL](INSTALL-CPANEL.md) step 9.
8. Keep `royalhousingbd-old` for at least a week.

## Rolling back
1. `php artisan down`.
2. Swap the two folders back (`royalhousingbd-old` → `royalhousingbd`).
3. If the update ran migrations that changed the database, restore the database backup you took in step 1 (new migrations are not reversible by simply switching folders).
4. `php artisan up`, `php artisan optimize:clear`.

## For developers: updating the code
- Pin and review: `composer.lock` and `pnpm-lock.yaml` fix every version. Run `composer audit` and `pnpm audit --prod` before each release.
- `protibimbok/laramod-admin` is required as `dev-master` (the lock file pins the exact commit). Do **not** run a blanket `composer update`: it also asks for `protibimbok/laramod` ^0.3, a framework upgrade that must be done and tested on its own.
- Build a release: `scripts/build-release.sh <version>` (runs the tests, style check and the front-end build, and produces the zip and its checksum).
- Gates before every release: `php artisan test && vendor/bin/pint --test && pnpm build`.
