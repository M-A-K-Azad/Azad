Table bookings on your own website. No booking portal and no fee for each guest.

* Guests choose the number of people, a day and a free time in a calendar
* Tables with seats, a smallest group and an area such as Inside or Terrace. Import and export as CSV
* Each booking gets the smallest free table that fits
* Tables that can be pushed together for larger groups
* First and last arrival for each weekday, for lunch and dinner, and times every 10 to 240 minutes
* Holidays and closed dates, also for every year, and single tables that are not available
* How long small and large groups stay, a break between two bookings, and a limit for guests who arrive together
* No double bookings: the table is checked again at the moment of booking
* Approve, reject, move and cancel bookings, or confirm new ones automatically
* Guests see, print, move or cancel their booking on a private page
* E-mails to you and to the guest, and a reminder before the visit
* A day plan with all tables on a time line and a list to print for the service
* A month calendar, a booking list with search and filters, CSV export, and a mark for guests who did not come
* Occasions and wishes such as a high chair, with your own list
* A phone number for larger groups, and an optional WhatsApp link
* Consent box, automatic deletion of old bookings, and the WordPress export and erase tools
* Your own texts and colours, 5 presets and a preview
* A block and the shortcode [wbw_table_reservation], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Table Bookings → Settings: enter your hours and who gets the e-mails.
4. Add your tables under Table Bookings → Tables.
5. Add the "WBW Table Reservation" block or [wbw_table_reservation] to a page.

== Shortcode ==
[wbw_table_reservation]
[wbw_table_reservation area="Terrace"]
[wbw_table_reservation guests="4" title="Your table with us"]

Options: title, guests (number chosen at first), area (only tables in this area).

== Frequently Asked Questions ==
= Do I have to add my tables? =
No. Without tables, the plugin counts guests against the number of seats in the settings. With tables, it also gives each booking its table.

= Which hours do I enter? =
The first and the last arrival. With 18:00-21:00, the last guests can come at 21:00 and stay as long as you set on the Seating tab.

= Can guests choose their table? =
They can choose an area. The plugin or you choose the table.

= Can guests pay a deposit? =
No. The plugin takes no payments.

= Who can see the bookings? =
Editors and administrators. A guest sees only their own booking, with a secret address.

== Known limitations ==
* Arrivals after midnight are not possible. A stay past midnight is not checked against bookings of the next day.
* A booking has at most two tables pushed together.
* Guests cannot change the number of people online. They cancel and book again, or call you.
* All times are in the time zone of your website.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.
* Reminders need visits to your website, or a real cron job, because WordPress starts its timed work with visits.

== Changelog ==
= 1.0.0 =
* First release.
