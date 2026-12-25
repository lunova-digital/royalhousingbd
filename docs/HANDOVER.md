# Royal Housing BD: handover

What you are receiving, what you own, and where to read more.

## What is delivered

| Part | Where | Notes |
| --- | --- | --- |
| Website and admin panel (source) | <https://github.com/lunova-digital/royalhousingbd> (branch `laravel`, tag `v1.0.0`) | Laravel 13 / PHP 8.3, MySQL, Blade public site in English and Bangla, React admin panel. |
| Ready-to-upload package | Release `royalhousingbd-1.0.0.zip` with its `.sha256` | Everything built and installed already; no Composer or Node needed. |
| Data pack | `database.sql`, `uploads.tar.gz`, `SHA256SUMS` | The content: listings, plots, text, settings, photos and documents. Sent separately. |
| Android app | <https://github.com/lunova-digital/royalhousingbd-android> (tag `v1.2`) | Native Kotlin app that shows the website. Signed release builds use **your** key. |
| iOS app | **not included** | There is no iOS project; `mobile/` in the web repository is only a starting point ([ARCHITECTURE](ARCHITECTURE.md#mobile-apps)). It needs a Mac, Xcode and an Apple Developer account and is quoted separately. |
| Hosting | **Yours** (shared cPanel hosting) | See [INSTALL-CPANEL](INSTALL-CPANEL.md). The developer's own server is not part of the delivery and its credentials are never shared. |

## Read in this order

1. [INSTALL-CPANEL.md](INSTALL-CPANEL.md): put the site on your hosting.
2. [USER-GUIDE.md](USER-GUIDE.md): run the site day to day from the admin panel.
3. [NOTIFICATIONS.md](NOTIFICATIONS.md): what you are told about, and how to switch emails on or off; the email server is set in the admin panel.
4. [OPERATIONS.md](OPERATIONS.md), [BACKUP-RESTORE.md](BACKUP-RESTORE.md), [UPGRADE.md](UPGRADE.md), [TROUBLESHOOTING.md](TROUBLESHOOTING.md): keeping it healthy.
5. [SECURITY.md](SECURITY.md), [ENV-REFERENCE.md](ENV-REFERENCE.md), [CREDENTIALS-REGISTER.md](CREDENTIALS-REGISTER.md): safety and who owns what.
6. [ARCHITECTURE.md](ARCHITECTURE.md), [QUALITY.md](QUALITY.md), [THIRD-PARTY-LICENSES.md](THIRD-PARTY-LICENSES.md): for any developer you hire.
7. [ACCEPTANCE.md](ACCEPTANCE.md): the checklist and sign-off.

## What you own and what you must supply

- The code, content, listings, masterplans, brochures and member data are yours. The repositories are public, so anyone can read the code; your content and member data are not in them.
- **Domain, DNS and hosting** with PHP 8.3, MySQL and a cron job (requirements in [INSTALL-CPANEL](INSTALL-CPANEL.md)).
- **Admin login.** Created from `ADMIN_EMAIL` / `ADMIN_PASSWORD` during install; change the password on first sign-in.
- **Email delivery.** A mailbox you control. Enter its SMTP details in the admin panel (Leads → Notification settings → Email server) and press *Send a test*. Until you do, notification emails are only written to a log.
- **Google sign-in** ("Continue with Google") uses your own Google Cloud OAuth client. Keep its owner account in your hands.
- **SMS codes** (password reset for members with only a mobile number) are **not connected** to an SMS gateway. Those members cannot reset by phone until one is added; members with an email address are unaffected.
- **Store accounts.** Google Play (and Apple, if ever needed) developer accounts are paid for and owned by you, and so is the Android signing key.
- **Backups and renewals** (domain, hosting) are yours; see [BACKUP-RESTORE](BACKUP-RESTORE.md).

## Acceptance

The checklist and the sign-off form are in [ACCEPTANCE.md](ACCEPTANCE.md). The evidence that the package works is in [QUALITY.md](QUALITY.md).
