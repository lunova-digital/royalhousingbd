# Architecture

## Stack

- **Backend:** Laravel 13, PHP 8.3, organised as [laramod](https://github.com/protibimbok/laramod) modules.
- **Database:** MySQL / MariaDB. Sessions, cache and the job queue also live in the database.
- **Public site:** server-rendered Blade pages with small TypeScript scripts. English and Bangla.
- **Admin panel:** React 19 + Tailwind v4 (shadcn/base-ui), served under `/admin`, talking to JSON under `/api/admin`.
- **Build:** Vite. **Images:** ImageMagick (resize, thumbnails, share images).
- **Hosting:** any PHP host with MySQL/MariaDB, including shared cPanel hosting (see [INSTALL-CPANEL](INSTALL-CPANEL.md)).
- **Tests:** PHPUnit on in-memory SQLite (`php artisan test`); style with Laravel Pint.

## Modules (`Modules/<Name>/`)

| Module | What it does |
| --- | --- |
| Site | Shared page data, the public layout, header/footer, WhatsApp links |
| Settings | Key/value site settings (contact, WhatsApp, SEO, brand, hero, legal text) |
| Media | Image and PDF storage |
| Auth | Admin login, logout, password change |
| Account | Public members: email/mobile sign-up, Google sign-in, saved listings, profile, password reset |
| Dashboard | Counts shown on the admin home |
| Listing | Listings, listing types, features, search and budget filter |
| Masterplan | SVG layouts and their plots; the interactive map |
| Content | Offers bar, videos, header notices, site-text overrides, Bangla content |
| Consultation | Free-consultation booking, slots, admin availability |
| Notification | Admin inbox, per-event emails, contact messages, reminders |
| Service | "Other services" |
| Home | Home, About, Gallery, Contact, Privacy, Terms, sitemap, robots |

A module only provides what its module class declares (routes, views, migrations, translations, Vite entries). The list and order are in `bootstrap/modules.php`; `php artisan laramod:list` prints them.

## Request flow

- Public: route → `…Pages` controller → `Site::page()` → Blade view. Copy comes from `lang/{en,bn}` files, which the admin can overwrite under **Content → Site text**.
- Admin: React app at `/admin`; each module registers its pages from `resources/js/dashboard.tsx`. Data goes through `/api/admin/*` with the session cookie and CSRF token.

## Data (main tables)

`users` (admin), `members`, `listings`, `listing_types`, `features`, `listing_images`, `locations`, `masterplans`, `plots`, `consultations`, `settings`, `text_overrides`, `translations`, `ticker_items`, `videos`, `notices`, `services`, `leads`, `notification_rules`, `admin_notifications`, plus Laravel's `sessions`, `cache`, `jobs`, `failed_jobs`.

## Background work

- **Queue worker** (`queue:work`, database queue): sends notification emails.
- **Scheduler** (`schedule:run`, every minute): consultation reminders about 24 hours ahead, pruning read inbox lines after 90 days, pruning failed jobs after 7 days.
- On a server with long-running processes, run `queue:work` under a process manager and `schedule:run` every minute from cron. On shared hosting set `QUEUE_FROM_SCHEDULER=true` and use only the one cron line.

## Third parties

| Service | Used for | Configured by |
| --- | --- | --- |
| Google OAuth | "Continue with Google" | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` |
| SMTP provider | Notification and password-reset emails | `MAIL_*` |
| WhatsApp | Click-to-chat links only (`wa.me`); no API | WhatsApp number in Settings |
| YouTube | Embedded videos | Links entered in the admin |
| Leaflet (bundled) | Masterplan map (your own SVG, no map tiles) | none |
| Map embed | Location map on the Contact page | Embed URL in Settings → Contact |

There is no SMS gateway, push-notification service or payment provider.

## Mobile apps

- **Android** (`royalhousingbd-android`): a Kotlin `WebView` app that opens `https://royalhousingbd.com/`, with a splash screen, pull-to-refresh, an offline screen and WhatsApp hand-off. It has no logic of its own; every change to the website shows in the app.
- **iOS:** not built. `mobile/` holds a Capacitor project (`npm run add:ios` on a Mac with Xcode creates it). It would also just wrap the website.

## Configuration

Environment values live in the server's `.env` file (never in git). `.env.example` lists every key and [ENV-REFERENCE](ENV-REFERENCE.md) explains each one. The email server is the exception: it is saved from the admin panel (encrypted with `APP_KEY`).
