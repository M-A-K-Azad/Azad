Visitors save a search for a vehicle, confirm it by e-mail, and hear from you when a matching vehicle arrives.

* A form for make, model, year, price range, body type, fuel type and transmission
* Alerts start only after the visitor confirms the e-mail address (double opt-in)
* E-mails as soon as possible, once a day or once a week, as the visitor likes
* New vehicles are found by themselves when you publish them, also with a planned date
* Works with the vehicles of WBW Vehicle Inventory Search, or with the vehicles of this plugin
* Your own vehicle pages with pictures, details and description, and CSV import and export
* Saved searches: visitors change, pause or delete each alert with a secret link, without an account
* An unsubscribe link in every e-mail, and the unsubscribe button of e-mail programs
* The confirmation shows vehicles that already fit
* Your own texts for the confirmation and for the alerts
* Limits for e-mails in one hour, alerts for one address and forms from one visitor
* The website checks alerts only when a vehicle is new, so it stays fast
* A list of all alerts with search, status and the number of vehicles sent, with CSV export
* Sold vehicles and vehicles you took offline are never sent
* Unconfirmed alerts are deleted after 7 days
* Show the newest vehicles below the form
* The WordPress export and erase tools for personal data
* Your own currency sign, kilometres or miles, colours, 5 presets and a preview
* A block and the shortcode [wbw_vehicle_inventory_alerts], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Add the "WBW Vehicle Inventory Alerts" block or [wbw_vehicle_inventory_alerts] to a page.
4. Inventory Alerts → Settings: check the texts of the e-mails.
5. Create an alert yourself, confirm it, and publish a vehicle that fits.

== Shortcode ==
[wbw_vehicle_inventory_alerts]
[wbw_vehicle_inventory_alerts vehicles="6"]
[wbw_vehicle_inventory_alerts make="Sample" title="New Sample vehicles by e-mail"]

Options: title (type none to hide it), make and model (fill in the form), vehicles (how many of the newest vehicles are shown below the form).

== Frequently Asked Questions ==
= When does the e-mail go out? =
The plugin looks once an hour. "As soon as possible" means at the next check. Daily and weekly e-mails go out from the hour that you choose.

= Which vehicles does an alert find? =
Vehicles that are published after the alert was confirmed. If a vehicle has no price, it does not fit a search with a price range.

= I published a vehicle, changed it and published it again. Do people get two e-mails? =
No. Each vehicle is announced once.

= Do visitors need an account? =
No. The secret link in the e-mails is enough. Visitors who lost it can ask for a new one below the form.

== Known limitations ==
* WordPress runs scheduled jobs when somebody visits the website. On a very quiet website, set up a real cron job at your host.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.
* A lower price does not start a new e-mail.
* Makes and models must be spelled alike in the vehicle and in the alert. The form suggests the ones you have.
* Vehicles of other inventory plugins are not used.

== Changelog ==
= 1.0.0 =
* First release.
