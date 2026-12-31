=== WBW Vehicle Rental Booking System – Car Rental ===
Contributors: webbuilderwordpress
Tags: car rental, booking, vehicle rental, rent a car, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Vehicle rental with daily, weekly and monthly rates, free dates, prices, locations, deposits, approval and a booking calendar.

== Description ==
Rent out cars, vans, bikes or trailers from your own website. No external booking service is needed.

* Vehicles with pictures, description, equipment, seats, suitcases, transmission and fuel type
* Daily, weekly and monthly rates. The plugin always uses the cheapest mix for the customer
* A list with search, filters, sorting, grid and list view, and a page for every vehicle
* A calendar that shows free days, and the price as soon as pickup and return are chosen
* More than one vehicle of the same kind, and no more bookings than vehicles
* Pickup locations, holidays, blackout dates and dates off for each vehicle
* Shortest and longest rental, and how the days are counted
* Security deposit for all or for each vehicle, and rental terms that customers accept
* Approve, reject, change and cancel bookings, or confirm new ones automatically
* Customers see, print or cancel their booking on a private page
* E-mails to your team, to the location and to the customer, and a reminder before the pickup
* A booking list with search, filters and CSV export, and a month calendar in the dashboard
* Consent box, automatic deletion of old bookings, and the WordPress export and erase tools
* Optional WhatsApp link, your own texts, currency sign and colours, 5 presets and a preview
* A block and the shortcode [wbw_vehicle_rental], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-vehicle-rental-booking. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the vehicles and the booking form are hidden, and your vehicles and bookings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your customers or their bookings. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
Bookings are stored on your own website and only editors and administrators can read them. Each customer gets a secret address that shows only their own booking. The plugin never asks for identity documents, driving licenses or payment details. It works with the personal data export and erase tools of WordPress and can delete old bookings automatically. If you add a WhatsApp number, customers who click that link go to wa.me (WhatsApp).

Full tutorial: https://webbuilderwordpress.com/wbw-vehicle-rental-booking-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-vehicle-rental-booking.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Vehicle Rental → Settings: currency, deposit, rental terms, dates and who gets the e-mails.
4. Add your vehicles under Vehicle Rental → Vehicles.
5. Add the "WBW Vehicle Rental" block or [wbw_vehicle_rental] to a page.

== Shortcode ==
[wbw_vehicle_rental]
[wbw_vehicle_rental category="SUV" columns="2"]
[wbw_vehicle_rental vehicle="Sample Comet"]

Options: title, vehicle (name or number: shows only its booking form), category, columns, per_page, search (yes or no).

== Frequently Asked Questions ==
= How is the price worked out? =
From the daily, weekly and monthly rates of the vehicle. A week is 7 days and a month is 30 days. The plugin uses the mix that costs the customer least. You can change the price in a booking.

= Can customers pay online? =
Not in this plugin. The price and the deposit are shown, and you take the payment yourself. You can mark a booking as paid.

= Can two customers book the same vehicle for the same dates? =
No. The dates are checked again at the moment of booking. When you have three of the same kind, three can be booked.

= Does the form ask for identity documents? =
No. Check documents when the customer picks up the vehicle.

== Known limitations ==
* Vehicles are rented by the day, not by the hour.
* The vehicle is returned at the location where it was picked up.
* Customers can cancel a booking themselves. To change the dates, they contact you.
* Extras such as child seats are not calculated.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.
* Reminders need visits to your website, or a real cron job, because WordPress starts its timed work with visits.

== Changelog ==
= 1.0.0 =
* First release.
