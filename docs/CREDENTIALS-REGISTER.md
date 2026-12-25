# Accounts and credentials register

Delivery is complete only when **every row names the client as owner** and nothing important stays under the developer's name. Fill this in with the client at handover; keep a copy offline. **Never write a password in this file.** Record *where it is kept* (a password manager entry name), not the secret.

| # | Item | Owner after handover | Where the secret is kept | Transferred / created on | Checked |
| --- | --- | --- | --- | --- | --- |
| 1 | Domain name registration | Client | | | ☐ |
| 2 | DNS hosting (who edits records) | Client | | | ☐ |
| 3 | Web hosting (cPanel) login | Client | | | ☐ |
| 4 | Hosting database name, user and password | Client | `.env` + password manager | | ☐ |
| 5 | HTTPS certificate (AutoSSL / issued by) | Client's host | automatic | | ☐ |
| 6 | Admin panel account (email) | Client | password manager | | ☐ |
| 7 | `APP_KEY` (in `.env`) | Client | offline backup with the database backup | | ☐ |
| 8 | Business mailbox used for notification emails (SMTP) | Client | the admin panel (encrypted) + password manager | | ☐ |
| 9 | Google Cloud project and OAuth client ("Continue with Google") | Client | `.env` (`GOOGLE_*`) | | ☐ |
| 10 | WhatsApp business number shown on the site | Client | n/a | | ☐ |
| 11 | Google Play developer account | Client | n/a | | ☐ |
| 12 | Android upload keystore and its passwords | Client | **offline, two copies in two places** | | ☐ |
| 13 | Apple Developer account (only if an iOS app is commissioned later) | Client | n/a | | ☐ |
| 14 | GitHub: the client's own copy (fork or transferred repository) of `royalhousingbd` and `royalhousingbd-android` | Client | n/a | | ☐ |
| 15 | Analytics / search-console / social-media profiles linked on the site | Client | n/a | | ☐ |
| 16 | Backups: where they are stored and who checks them | Client | n/a | | ☐ |

## Not handed over (and why)
The developer's own hosting server, its access keys and deployment secrets are **not** part of this delivery and are never included in the package, the repositories or the documents. The client's site runs on the client's hosting with the client's own credentials.

## After handover
- The developer removes the client's data from developer-held machines (test databases, exports, mail logs) and confirms it in writing, if the client asks for that.
- Anything shared by email or chat during the project (test passwords, temporary keys) is **rotated** by the client now that the project is closed.
