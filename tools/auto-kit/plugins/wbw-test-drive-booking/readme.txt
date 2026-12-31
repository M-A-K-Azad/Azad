Test drive appointments for car dealers on your own website. No external booking service is needed.

* Vehicles with picture, description, duration, locations and dates off. Import and export as CSV
* Hours for each weekday, with breaks, and times every 10 to 240 minutes
* A calendar that shows visitors only free days and times
* Never two test drives with the same vehicle at the same time, with a break between them that you choose
* Locations with address, phone, e-mail and their own closed dates
* Staff: each test drive goes to a person who is free, and that person gets an e-mail
* Approve, reject, move and cancel test drives, or confirm new ones automatically
* Customers see, print, move or cancel their test drive on a private page
* E-mails to your team and to the customer, and a reminder before the appointment
* Customers confirm that they have a driving license. License numbers and pictures are never asked for
* A list with search, filters and CSV export, and a month calendar in the dashboard
* Consent box, automatic deletion of old bookings, and the WordPress export and erase tools
* Optional WhatsApp link, your own texts and colours, 5 presets and a preview
* A block and the shortcode [wbw_test_drive_booking], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Test Drives → Settings: enter your hours and who gets the e-mails.
4. Add your vehicles under Test Drives → Vehicles.
5. Add the "WBW Test Drive Booking" block or [wbw_test_drive_booking] to a page.

== Shortcode ==
[wbw_test_drive_booking]
[wbw_test_drive_booking vehicle="2027 Sample Comet GT"]
[wbw_test_drive_booking title="none"]

Options: title, vehicle (name or number, for a page about one vehicle).

== Frequently Asked Questions ==
= Can two people book the same vehicle at the same time? =
No. The time is checked again at the moment of booking. You also choose a break between two test drives.

= Does the form ask for the driving license? =
Only for a tick that the customer has a valid license and brings it. Numbers and pictures are not asked for and not stored.

= Can customers change their test drive? =
Yes, until the number of hours before the appointment that you choose. You can also switch this off.

= Can I use different hours for each location? =
Opening hours are the same for all locations. Each location can have its own closed dates.

== Known limitations ==
* All times are in the time zone of your website.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.
* Reminders need visits to your website, or a real cron job, because WordPress starts its timed work with visits.

== Changelog ==
= 1.0.0 =
* First release.
