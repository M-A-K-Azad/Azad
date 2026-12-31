=== WBW Vehicle Maintenance Schedule – Next Service Date and Mileage ===
Contributors: webbuilderwordpress
Tags: car maintenance, service schedule, oil change, garage, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Visitors enter their car and last service, and see when each part is due next, by date and by mileage.

== Description ==
* Uses make and model, year, mileage now, mileage and date of the last service, and distance per year
* Engine oil, oil filter, air filter, cabin filter, brake inspection, brake fluid, coolant, spark plugs, transmission fluid, tire rotation and battery inspection
* Up to three parts of your own, for example a timing belt
* Your own interval for each part: distance, months or both. The earlier one counts
* Visitors can change every interval to match their owner's manual, and enter when a part was last changed
* Shows the next service, a table with mileage, date and status, and the coming mileage milestones
* Kilometres or miles, Reset and Print buttons. Results change while typing
* Your own starting values, title, note, colours, 5 presets and a preview
* A block and the shortcode [wbw_vehicle_maintenance_schedule], also in Elementor and other builders
* Works on phones, with the keyboard and with screen readers. Translation ready. No libraries and no tracking

The owner's manual of a vehicle takes priority over this general schedule. The page always says so.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-vehicle-maintenance-schedule. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the plugin shows nothing on your pages, and everything you saved is kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and what visitors type stays in their browser. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-vehicle-maintenance-schedule-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-vehicle-maintenance-schedule.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Maintenance Schedule → General and Intervals: choose kilometres or miles and check the intervals.
4. Add the "WBW Vehicle Maintenance Schedule" block or [wbw_vehicle_maintenance_schedule] to a page.

== Shortcode ==
[wbw_vehicle_maintenance_schedule]
[wbw_vehicle_maintenance_schedule car="Your model" oil_km="15000" oil_mo="12"]

Options: title, car, year, mileage, service, date (2026-05-31), yearly, and for each part a distance and a number of months: oil_km, oil_mo, filter_km, filter_mo, air_, cabin_, brakes_, fluid_, coolant_, spark_, gear_, tires_, battery_, own1_, own2_, own3_. "_km" is the distance, also when you use miles.

== Frequently Asked Questions ==
= Do the intervals come from car makers? =
No. The first numbers are only examples. Enter the intervals that suit the vehicles you work with. Visitors can change them to match their owner's manual.

= How is the date worked out? =
From the months since the last service, and from the distance per year. The earlier date is shown.

= Does it send reminders? =
No. It shows and prints a schedule, and stores nothing.

== Known limitations ==
* Distances are not converted when you change between kilometres and miles.
* Dates for a mileage are guesses, because they use the distance per year.

== Changelog ==
= 1.0.0 =
* First release.
