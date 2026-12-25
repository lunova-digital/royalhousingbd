# Acceptance and sign-off

The delivery counts as complete when every line below is ticked and both sides sign. Run these on the **client's own hosting and domain**, with the client present or watching.

## A. Package received
- [ ] Source repositories (`royalhousingbd`, `royalhousingbd-android`) at tag `v1.0.0`, `CHANGELOG.md` read
- [ ] Release package `royalhousingbd-1.0.0.zip` and its `.sha256` file; the checksum matches
- [ ] Data pack: `database.sql`, `uploads.tar.gz`, `SHA256SUMS` (all verified)
- [ ] Documents: handover, install, user guide, notifications, operations, backup/restore, upgrade, troubleshooting, security, env reference, architecture, quality report, third-party licences, credentials register
- [ ] Android app: source, signed release (AAB for Play, APK for direct install), store listing text
- [ ] Secrets sent separately (not in the repositories or the package)

## B. Installed by the client (no help from the developer during the install)
- [ ] Installed following [INSTALL-CPANEL](INSTALL-CPANEL.md) alone; time taken: ______
- [ ] Home, projects, a project, map, gallery, about, contact, privacy and terms open, in **English and Bangla**, on phone and desktop, over HTTPS
- [ ] Search and filters on projects; the plot map opens and a plot can be selected
- [ ] The WhatsApp buttons open the right number
- [ ] Member sign-up and sign-in work; **Continue with Google** works
- [ ] The admin panel: sign in, **change the password**, edit a listing, upload a photo, see it on the site

## C. Notifications and background jobs
- [ ] **Email server** saved in the admin; **Send a test** arrives in the client's inbox
- [ ] A test **consultation booking** appears in **Inbox** and **Consultations** and the notification email arrives
- [ ] A **contact message** appears under **Leads**
- [ ] Switching an event's email **off** stops that email but keeps the Inbox entry; switching it back **on** restores it
- [ ] The cron job is set (every minute) and the queue is empty after a minute
- [ ] A member's header bell remembers what was read after sign-out and sign-in

## D. Safety
- [ ] A backup was taken and **restored** into a second database; the row counts match
- [ ] `APP_KEY` and `.env` are backed up by the client
- [ ] [CREDENTIALS-REGISTER](CREDENTIALS-REGISTER.md) is complete: every account is in the client's name
- [ ] `APP_DEBUG=false`, HTTPS forced, `.env` not reachable from the web (`https://your-domain/.env` gives 404/403)

## E. Android
- [ ] The signed build installs on a phone and opens the client's domain
- [ ] Play Console upload steps shown; the client holds the keystore and its passwords

## F. Training
- [ ] A walkthrough session was held (date: ______); the client completed these unaided: add a listing, answer a booking, edit site text, change an event's notification setting, take a backup

## Terms to agree before signing (fill in; the developer and the client decide these together)

| Term | Agreed |
| --- | --- |
| Defect (warranty) period after acceptance, and what counts as a defect | ______ |
| Support scope, hours and response times after that period | ______ |
| What is out of scope (new features, content entry, hosting faults, third-party service changes) | ______ |
| Ownership and licence of the code and content | ______ |
| What the client must keep up: hosting and domain renewals, updates, backups | ______ |
| iOS app | **Not included.** There is no iOS project; it needs a Mac, Xcode and an Apple Developer account and is quoted separately |

## Sign-off

Client name / role: ______________________  Signature: ____________  Date: ________

Developer name / role: ___________________  Signature: ____________  Date: ________

The defect period starts on the date above.
