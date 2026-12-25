# Royal Housing BD: handover

What you are receiving, what you own, and where to read more.

## What is delivered

| Part | Where | Notes |
| --- | --- | --- |
| Website and admin panel | <https://github.com/lunova-digital/royalhousingbd> (branch `laravel`) | Laravel 13 / PHP 8.3, MySQL, Blade public site, React admin. Live at <https://royalhousingbd.com>. |
| Android app | <https://github.com/lunova-digital/royalhousingbd-android> | Native Kotlin shell that shows the website, v1.2, package `lunovadigital.royalhousingbd`. |
| iOS app | **not included yet** | There is no iOS project. `mobile/` in this repository is a Capacitor starting point (see [ARCHITECTURE](ARCHITECTURE.md#mobile-apps)). Apple signing and the App Store need your own Apple Developer account. |
| Hosting | Lunova Digital server | Deploys, TLS certificate, database and uploaded files. See [OPERATIONS](OPERATIONS.md). |

## Read in this order

1. [USER-GUIDE.md](USER-GUIDE.md): how to run the site day to day from the admin panel.
2. [NOTIFICATIONS.md](NOTIFICATIONS.md): what you are told about, and how to switch emails on or off.
3. [ARCHITECTURE.md](ARCHITECTURE.md): how the system is built, for any developer you hire.
4. [OPERATIONS.md](OPERATIONS.md): deploying, rolling back, logs, backups.
5. [ACCESS.md](ACCESS.md): database and file access, and **the risks of having it**.

## What you own and what you must supply

- The code, content, listings, masterplans, brochures and member data are yours.
- **Admin login.** The admin account is created from the `ADMIN_EMAIL` / `ADMIN_PASSWORD` values on the server. Sign in once and change the password.
- **Email delivery.** Notification emails need an email account. Enter its SMTP details in the admin panel (Leads → Notification settings → Email server) and press *Send test*. Until then, emails are only written to a log. See [NOTIFICATIONS.md](NOTIFICATIONS.md#email-setup).
- **Google sign-in** ("Continue with Google") uses your Google Cloud OAuth client. Keep its owner account in your hands.
- **SMS codes** (password reset for members with only a mobile number) are not connected to an SMS gateway. Those members cannot reset by phone until one is added.
- **Store accounts.** Google Play and Apple developer accounts are paid for and owned by you.

## Acceptance checklist

- [ ] Public pages load: home, projects, a project page, map, gallery, contact, privacy, terms.
- [ ] A test consultation booking appears under **Leads → Consultations** and in the **Inbox**.
- [ ] A test email from **Leads → Notification settings → Send a test** arrives.
- [ ] You can sign in to the admin, change the password and edit a listing.
- [ ] The Android app opens the site and the WhatsApp buttons work.
- [ ] You have read [ACCESS.md](ACCESS.md) and chosen whether to take database access.

Sign-off: ______________________  Date: ______________
