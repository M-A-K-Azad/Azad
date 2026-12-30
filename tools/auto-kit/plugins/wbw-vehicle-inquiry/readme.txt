* Visitors ask about the price, availability, financing, more details or a callback
* The form knows the vehicle: from the title of the page or from the shortcode, with stock number and price
* Questions that fit the choice: down payment and loan duration, or a good time to call
* A lead list with status, salesperson, internal notes, follow-up date, search, filters and CSV export
* E-mails to your team, to a new salesperson and on the follow-up day
* Answer a customer by e-mail from the lead. Add leads yourself, for example after a call
* Consent box, privacy notice, automatic deletion after a number of months, and the WordPress export and erase tools
* No marketing e-mails, and protection against robots without a captcha
* Optional WhatsApp link with the vehicle in the message
* Your own texts, currency sign, colours, 5 presets and a preview
* A block and the shortcode [wbw_vehicle_inquiry], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Vehicle Leads → Settings → E-mail and privacy: enter who gets the inquiries.
4. Add the "WBW Vehicle Inquiry" block or [wbw_vehicle_inquiry vehicle="page"] to a vehicle page.

== Shortcode ==
[wbw_vehicle_inquiry vehicle="page"]
[wbw_vehicle_inquiry vehicle="2022 Sample SUV" stock="A-104" kind="price" price="$24,900"]

Options: title, vehicle (page: the title of the page), stock, price, kind (price, availability, financing, details, callback).

== Frequently Asked Questions ==
= Does it need another plugin for the vehicles? =
No. It works on any page. It also works next to WBW Vehicle Inventory Search.

= Who can see the leads? =
Editors and administrators of your website.

= Does it send advertising to my customers? =
No. Customers get one confirmation, and the answers that you send yourself.

== Known limitations ==
* Salespeople need a user account with the role Editor or Administrator.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.
* Follow-up e-mails need visits to your website, or a real cron job, because WordPress starts its timed work with visits.

== Changelog ==
= 1.0.0 =
* First release.
