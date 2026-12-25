# Notifications

The site tells you what happens in two ways: the **inbox** inside the admin panel and **emails**. You choose, per event, which you want.

## Events

| Event | When | Email by default |
| --- | --- | --- |
| Consultation booked | A visitor books a free consultation | On |
| Consultation confirmed, done or cancelled | You change a booking's status | On |
| Consultation reminder | About 24 hours before a pending or confirmed booking | On |
| New member | Someone creates an account or uses Google sign-in | Off |
| Contact message | A visitor sends the Contact form | On |

## Switches (Leads → Notification settings)

For each event:

- **Keep in the inbox**: the event is saved in the inbox (the bell). Turning this off means it is not kept. For *Contact message* it also means the message is not stored at all.
- **Send an email**: an email is sent in the background.
- **Send to**: the recipients, separated by commas. Empty means the **contact email** in Site → Settings → Contact.
- **Send a test**: sends a real email now, so a wrong mail setup shows an error on screen instead of failing silently later.

Turning the email off never removes the inbox line.

## Email setup

Emails are delivered through an email server you enter in the admin panel: **Leads → Notification settings → Email server (SMTP)**.

1. Get the details from your hosting or email provider. On cPanel: *Email Accounts → Create*, then *Connect Devices* shows the host (usually `mail.yourdomain.com`), the port (465 with SSL/TLS, or 587 with STARTTLS), and the username (the full address).
2. Fill in host, security, port, username, password and the address and name emails are sent from.
3. Type your own address in **Send a test to** and press **Send test**. It sends with what is on screen, before you save, and shows the server's real answer if it fails (wrong password, blocked port, and so on).
4. Switch **Send email through this server** on and press **Save email server**.

The password is stored encrypted and is never shown again; leave the box empty to keep it. If the switch is off, the server's own `MAIL_*` values (in `.env`) are used, which on a fresh install only write emails to a log. The same server also sends members' password-reset emails.

Moving the site to another server: keep its `APP_KEY`, or the saved password cannot be read and must be typed again.

## How it works

1. Something happens (a booking, a sign-up, a contact message).
2. The app writes the inbox line immediately, if the event's inbox is on.
3. If its email is on, a job is put on the queue. The queue worker on the server sends it, and retries twice (after 1 and 5 minutes) if the mail server is down.
4. A problem sending an email never blocks the visitor's booking or sign-up; it is logged.
5. The scheduler sends reminders every 15 minutes and removes read inbox lines older than 90 days.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| Inbox fills but no emails | No email server saved (the page shows a red notice), or wrong details: use **Send test** on the Email server card |
| "Send a test" works but real events do not email | Queue worker not running (hosting `status` shows `queue: false`) |
| No reminders | Scheduler not running (`scheduler: false`), or the booking is more than 24 hours away or already reminded |
| Emails go to spam | Send from an address on your own domain (the "Send from" box) and set SPF/DKIM with your mail provider |

## For developers

- Code: `Modules/Notification`. Events are listed in `Support/Events.php`. Fire one with `Notifier::dispatch($event, $title, $body, $adminPath, $data)` or a helper such as `Notifier::consultationBooked($consultation)`.
- To add an event: add it to `Events::CATALOG`, call the notifier where it happens, add a test in `Modules/Notification/Tests/Feature`.
- Email job: `Jobs/SendNotificationEmail`. A new booking keeps its own richer email (`Modules/Consultation/Mail/ConsultationBooked`); other events use `Mail/NotificationMail`.
