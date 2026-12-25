# Changelog

## 1.0.0 (delivery release)

### Website and admin
- Public site in English and Bangla: home, projects (plots, flats, property) with search and budget filter, interactive project masterplan map, gallery, about, contact, privacy, terms, "Other services".
- Admin panel: listings, listing types, features, locations, masterplans and plots, offers bar and first-visit pop-up, header notices, videos, site text and Bangla content, settings (contact, social, SEO and brand, about, legal, hero).
- Free consultation booking with admin availability and a bookings list.
- Public member accounts: email or mobile sign-up, Google sign-in, saved listings, profile, password reset.

### Notifications (new)
- Admin inbox with unread bell; per-event email switches and recipients (consultation booked, changed, reminder; new member; contact message); contact messages list.
- Email server (SMTP) set up from the admin panel, with a test send; password stored encrypted.
- Members' header bell remembers what they have read on the server.
- Background work: queue worker or, on shared hosting, the scheduler (`QUEUE_FROM_SCHEDULER`).

### Hosting
- MySQL/MariaDB. Runs on shared cPanel hosting: image resizing falls back to PHP GD when ImageMagick or `proc_open` is unavailable; web root can be outside the application folder (`deploy/cpanel`, `PUBLIC_PATH`).
- `scripts/build-release.sh` builds the upload-ready package; `scripts/export-data.sh` exports database and uploads; `scripts/licenses.sh` lists third-party licences.

### Security
- Dependencies updated for published advisories (Laravel 13.49, Symfony 7.4.27, Guzzle, CommonMark, Carbon, phpseclib, React Router); `composer audit` and `pnpm audit` are clean.
- The first-admin seeder refuses an empty, default or short password on a live site; `.env.example` no longer carries a default admin login.

### Mobile
- Android app 1.2 (separate repository). iOS is not included.
