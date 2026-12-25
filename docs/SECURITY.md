# Security

## What protects the site
- Admin pages and the admin API require a signed-in admin. Admin and member sign-in, registration and password-reset requests are rate-limited.
- Passwords are stored hashed; members' reset codes expire.
- The email-server password is stored **encrypted** (with `APP_KEY`) and is never shown again after saving.
- Forms use CSRF protection; uploads are checked for type and size; the web root contains only `public/` (Layout A) or an `index.php` plus assets (Layout B). `.env`, `storage/` and `vendor/` are outside it.
- Dependencies are pinned in `composer.lock` and `pnpm-lock.yaml` and were audited (`composer audit`, `pnpm audit --prod`: clean on the delivery date; see [QUALITY](QUALITY.md)).

## What you must do
1. **Change the first admin password** at once and use a password manager. There is one admin account.
2. Keep `APP_DEBUG=false`, `APP_ENV=production`, and keep `.env` readable only by your hosting user (permission 600/640).
3. **Back up `APP_KEY`** with the database. Never publish `.env` or paste it into a chat or ticket.
4. Use HTTPS everywhere (`APP_URL=https://…`; enable "Force HTTPS" in your hosting if offered).
5. Keep PHP updated (use the newest 8.3 or 8.4 your host offers) and install new releases. Run `composer audit` and `pnpm audit --prod` before building a new release.
6. Remove accounts of people who leave: the SMTP mailbox, hosting, Google Cloud project, Play Console, GitHub.
7. Check **Leads** and the **Inbox** regularly: they contain visitors' names, phone numbers and emails. Handle that data as personal data; the contact-form copy can be switched off under **Leads → Notification settings** ("Keep in the inbox").

## Reporting a problem
If you find a security problem, do not post it publicly. Tell the person who maintains your site privately, with the steps to reproduce.

## Known limits
- Mobile-number-only password reset codes are **not delivered** (no SMS provider connected); see [HANDOVER](HANDOVER.md).
- There is no two-factor sign-in for the admin. Use a long, unique password.
- The `protibimbok/laramod-admin` package is pinned to a development branch (`dev-master`) by the lock file; update it only deliberately ([UPGRADE](UPGRADE.md)).
