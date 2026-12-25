# Admin user guide

Sign in at **your-domain/admin** (it opens the admin login page, `/admin/login`; the public member sign-in at `/login` is a different page). Use the menu on the left. The bell at the top right shows how many things need your attention.

> First thing: sign in, open your account menu and **change the password**.

## Every day

| I want to… | Go to |
| --- | --- |
| See what happened on the site | **Leads → Inbox** (the bell). Bookings, new members, contact messages, reminders. |
| Confirm or cancel a consultation | **Leads → Consultations**. Call or WhatsApp the visitor from the row, then **Confirm**. |
| Read messages from the Contact page | **Leads → Contact messages**. Mark them handled when done. |
| Set up the email account the site sends from | **Leads → Notification settings → Email server (SMTP)**. Press *Send test* to check it. |
| Choose what is emailed to me | **Leads → Notification settings** (see [NOTIFICATIONS](NOTIFICATIONS.md)). |

## Properties

- **Content → Listings**: add or edit a property or plot: title, price text, location, photos, amenities, optional PDF brochure. The budget filter reads the price; type the amount in Taka in the *price amount* field if the text is unusual. "Call for price" listings drop out of budget searches.
- **Content → Listing types**: the kinds of property (each one is a public page, such as `/plot`). **Features** are the amenities. **Locations** are the areas.
- **Content → Masterplans**: a project layout. Upload the SVG, fill in the info, then click plots on the builder to enter size, price and status (available, booked, sold). The public map shows the colours live. A listing can link to a masterplan.

## Homepage and content

- **Content → Homepage → Offers**: lines that rotate in the bar at the top of every page. One can be the **pop-up** shown on a visitor's first visit; its picture must be 16:9 (at least 1280×720).
- **Content → Homepage → Notifications**: the visitor-facing bell (announcements). Publishing one raises every visitor's red number once. Signed-in members keep their read state across devices.
- **Content → Homepage → Videos**: YouTube links shown on the site.
- **Content → Site text**: every public sentence, rewritable per language. Empty = the built-in text.
- **Content → Bangla content**: Bangla versions of listings and other content you entered.
- **Site → Other services**: the extra services shown on the site.

## Site settings (Site → Settings)

Tabs: **Contact** (phone, email, address, WhatsApp number, map), **Social**, **SEO & Brand** (name, logo, share image, meta), **About page** (text, team), **Legal** (Privacy and Terms text; keep it current, see below), **Hero** (the home page banner).

The **contact email** is where notification emails go unless you choose other recipients.

## Consultations

**Leads → Availability** sets the days, hours, slot length, notice period and how you meet (phone, WhatsApp, office, video). Switch bookings off there to hide the floating "Book a free consultation" button. Times are Bangladesh time.

## Members

Visitors can create an account (email or mobile, or Google) to save listings. Members are not admins and cannot reach the admin panel. You are told about each new member in the inbox if that event is on.

## Privacy note

The Contact page sends each message to WhatsApp **and** stores a copy for you under *Contact messages*. Mention this, and the consultation and member data you keep, in the **Legal → Privacy** text. If you prefer not to store contact messages, switch **Keep in the inbox** off for "Contact message" in Notification settings; nothing is then saved.

## Getting help

If something looks wrong, note the page and the time, then send it to your developer or hosting contact together with the **Operations → logs** output ([OPERATIONS](OPERATIONS.md)).
