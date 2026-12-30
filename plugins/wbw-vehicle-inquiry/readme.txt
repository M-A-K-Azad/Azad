=== WBW Vehicle Inquiry and Lead Management – Car Dealer Leads ===
Contributors: webbuilderwordpress
Tags: car dealer, lead management, inquiry form, crm, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Vehicle inquiry forms for car dealers, and a lead list with status, salesperson, notes and follow-up dates.

== Description ==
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

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-vehicle-inquiry. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the forms are hidden, and all leads are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your customers or their inquiries. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
Leads are stored on your own website and only editors and administrators can read them. The plugin sends no marketing: customers get one confirmation, and an answer when you send one. It works with the personal data export and erase tools of WordPress and can delete old leads automatically. If you add a WhatsApp number, customers who click that link go to wa.me (WhatsApp).

Full tutorial: https://webbuilderwordpress.com/wbw-vehicle-inquiry-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-vehicle-inquiry.zip → Install Now → Activate.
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
