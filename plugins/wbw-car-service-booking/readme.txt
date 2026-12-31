=== WBW Car Service Booking System – Appointments for Garages ===
Contributors: webbuilderwordpress
Tags: booking, car service, garage, appointment, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Online appointments for garages: services, free times, mechanics, service bays, approval, e-mails and a booking calendar.

== Description ==
Appointments for car workshops on your own website. No external booking service is needed.

* Services with category, duration, price and description. Import and export as CSV
* Opening hours for each weekday, with breaks, and times every 10 to 240 minutes
* Holidays and closed dates, also for every year
* A calendar that shows customers only free days and times
* Mechanics and service bays, each for all or only some services, with their own days off
* No double bookings: the time is checked again at the moment of booking
* Approve, reject, move and cancel bookings, or confirm new ones automatically
* Customers see, print, move or cancel their booking on a private page
* E-mails to your garage, to the mechanic and to the customer, and a reminder before the appointment
* A booking list with search, filters and CSV export, and a month calendar in the dashboard
* Add bookings yourself, for example after a call
* Consent box, automatic deletion of old bookings, and the WordPress export and erase tools
* Optional WhatsApp link, your own texts, currency sign and colours, 5 presets and a preview
* A block and the shortcode [wbw_car_service_booking], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-car-service-booking. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the booking form is hidden, and your services and bookings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your customers or their bookings. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
Bookings are stored on your own website and only editors and administrators can read them. Each customer gets a secret address that shows only their own booking. The plugin works with the personal data export and erase tools of WordPress and can delete old bookings automatically. If you add a WhatsApp number, customers who click that link go to wa.me (WhatsApp).

Full tutorial: https://webbuilderwordpress.com/wbw-car-service-booking-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-car-service-booking.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Service Bookings → Settings: enter your opening hours and who gets the e-mails.
4. Add your services under Service Bookings → Services.
5. Add the "WBW Car Service Booking" block or [wbw_car_service_booking] to a page.

== Shortcode ==
[wbw_car_service_booking]
[wbw_car_service_booking category="Tires"]
[wbw_car_service_booking service="Oil change" title="Book an oil change"]

Options: title, service (name or number of the service chosen at first), category.

== Frequently Asked Questions ==
= How does the plugin know which times are free? =
A time is free when the service fits into your opening hours and a mechanic and a service bay are free. Without mechanics and bays, you set how many vehicles you take at the same time.

= Can customers pay in the form? =
No. The price is shown for information.

= Can customers change their booking? =
Yes, until the number of hours before the appointment that you choose. You can also switch this off.

= Who can see the bookings? =
Editors and administrators. A customer sees only their own booking, with a secret address.

== Known limitations ==
* One booking is for one service and must end on the same day.
* All times are in the time zone of your website.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.
* Reminders need visits to your website, or a real cron job, because WordPress starts its timed work with visits.

== Changelog ==
= 1.0.0 =
* First release.
