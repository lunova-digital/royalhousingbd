# Quality report

What was checked before delivery, how, and with what result. Dates are the delivery date, 26 December 2026; code revision `a1c937d` or later in the `laravel` branch. Anything not done is listed at the end, not hidden.

## 1. Automated checks (every commit)

| Check | Command | Result |
| --- | --- | --- |
| Tests | `php artisan test` | **132 passed**, 0 failed (1305 assertions). They run on an in-memory database and need no server. |
| Code style | `vendor/bin/pint --test` | passed |
| Type check (admin panel) | `tsc -p tsconfig.app.json --noEmit` | no errors |
| Front-end build | `pnpm build` | built |
| PHP dependency advisories | `composer audit --no-dev` | **no advisories** (after updating Laravel, Symfony, Guzzle, CommonMark, Carbon, phpseclib) |
| JavaScript dependency advisories | `pnpm audit --prod` | **no known vulnerabilities** (after updating React Router) |
| Licences | `scripts/licenses.sh` | all production packages are MIT, BSD, Apache-2.0, ISC or 0BSD ([THIRD-PARTY-LICENSES](THIRD-PARTY-LICENSES.md)) |

The same checks run on every push in `.github/workflows/ci.yml`.

## 2. Clean-room install rehearsal (the shared-hosting test)

The release package was installed the way the client will do it, on a machine that had **none of the developer's setup**:

- Empty database server (MariaDB 13.1), empty database, a database user limited to that database.
- PHP started with `proc_open`, `exec`, `shell_exec`, `passthru`, `system` and `popen` **disabled** and **no ImageMagick** on the path, which is the usual situation on shared hosting.
- Only the files from the package and the **delivery data pack** (`--delivery`: no admin account, mail password, sessions or queue). No Composer, no Node, no developer tools.

| Step | Result |
| --- | --- |
| Verify checksums of the data pack | both files OK |
| Import `database.sql`, extract `uploads.tar.gz` | OK |
| `.env` from `.env.example`; `key:generate`; `storage:link` | OK |
| `db:seed --force` with the password `password` | **refused** with a clear message; no admin created |
| `db:seed --force` with a strong password | one admin created; listings, plots and settings unchanged |
| 15 public and admin pages (home, about, projects with sorting, gallery, contact, map, consultation, sign-in, register, privacy, terms, sitemap, health, admin sign-in) | all **200** |
| An uploaded photo through `/storage/…` | 200 |
| `/.env` requested over the web | **404** |
| Errors or warnings in the server log | **0** |
| Admin photo upload (3200 px) | stored at 1920 px with a 640 px thumbnail (PHP GD fallback) |
| Member avatar upload (900x600) | stored 256x256 |
| Share picture for a listing | 200, 1200x630 JPEG |
| Admin signs in, saves the email server in the admin panel | OK; the password is not returned by the interface |
| **Send a test** to a local mail receiver | delivered |
| A visitor books a consultation; a visitor sends a contact message | both created |
| **One** `php artisan schedule:run` (the single cron line) | sent all 3 queued emails; the queue and the failed-jobs table ended empty |
| The same site with the classic `public_html` layout (Layout B) | home, projects, gallery, health and assets all 200 |
| Another admin account from the developer's side | not present in the delivered database |

## 3. Backup and restore drill

The delivery data was restored into a **second empty database** and compared with the source: **33 of 33 tables have identical row counts**, and the table checksums of `listings`, `plots`, `settings` and `services` are **identical**.

## 4. Package contents checked

The release package was searched for server addresses, private keys, access tokens, the developer's email and home folder, the deployment secrets file and `.env`: **none found**. The package contains `.env.example` only, with no default admin login. Developer-only files (tests, deployment files of the original hosting, build tooling) are not in it.

## 5. Not done (so nobody assumes it was)

- **Performance audit (Lighthouse/PageSpeed)** was not run. Run it once on your live domain and keep the result.
- **Browser and phone matrix** (several real devices and browsers) was not tested by the developer. The acceptance checklist ([ACCEPTANCE](ACCEPTANCE.md)) asks you to check the main pages on a phone and a desktop.
- **The admin screens were not viewed in a browser by the developer** in this delivery cycle; they pass the type check and build, and their back-end is covered by tests and by the API steps above. Please run section B and C of the acceptance list.
- **An install on a real cPanel account** was not performed; the rehearsal imitates its limits. The first real install is part of acceptance.
- **Load testing** was not done.
- **SMS codes** are not connected to any provider (see [HANDOVER](HANDOVER.md)).
- **iOS** is not included.
