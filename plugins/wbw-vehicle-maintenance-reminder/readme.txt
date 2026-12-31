=== WBW Vehicle Maintenance Reminder – Car Service Alerts ===
Contributors: webbuilderwordpress
Tags: car maintenance, reminder, oil change, vehicle, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

A private dashboard for vehicle reminders by date, mileage or both, with e-mails, repeats and several vehicles.

== Description ==
Members of your website save their vehicles and never forget the next oil change, inspection or insurance renewal.

* A private dashboard for every logged-in member
* Several vehicles for one person, each with a picture, mileage and registration number
* Reminders for engine oil, oil filter, tire rotation, brake inspection, battery, air filter, coolant, insurance, registration and any other task
* Reminders by date, by mileage or both: the earlier one counts
* With the usual distance in a month, reminders by mileage also come when nobody updates the mileage
* Mark as done with date and mileage: the next reminder is planned by itself
* Move a reminder to another day or mileage
* Badges for overdue and due soon
* E-mails before the due day, on the due day, and repeats when it is late. All reminders of one day are in one e-mail
* Every member can switch off their own e-mails
* Your own suggested intervals for every task
* Your own subject and text for the e-mail
* Choose which user roles can use it, and how many vehicles one person can save
* Change the owner of a vehicle or give other users access, only to look or also to change
* Lists with search, filters and CSV export for your team
* Works together with the other WBW garage plugins: vehicles can be taken over, and a new mileage is shared
* The WordPress export and erase tools for personal data
* Kilometres or miles, your own colours, 5 presets and a preview
* A block and the shortcode [wbw_vehicle_reminders], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-vehicle-maintenance-reminder. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the dashboard is hidden, no reminders are sent, and all vehicles and reminders are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your members or their vehicles. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
Vehicles and reminders are stored on your own website and belong to one WordPress user. Other members cannot open them. Editors and administrators see them in the dashboard. The plugin works with the personal data export and erase tools of WordPress. When a user is deleted together with their content, their vehicles go too. No outside service is used.

Full tutorial: https://webbuilderwordpress.com/wbw-vehicle-maintenance-reminder-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-vehicle-maintenance-reminder.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Add the "WBW Vehicle Reminders" block or [wbw_vehicle_reminders] to a page.
4. Let visitors register: Settings → General → Membership.
5. Vehicle Reminders → Settings: check the intervals and the e-mail.

== Shortcode ==
[wbw_vehicle_reminders]
[wbw_vehicle_reminders title="My car"]

Options: title (type none to hide it).

== Frequently Asked Questions ==
= Who can see the vehicles? =
The member who saved them, your editors and administrators, and users to whom an administrator gave access.

= When are the e-mails sent? =
From the hour that you choose, once for each stage: before the due day, on the due day, and again while it is late if you want that.

= How can a reminder by mileage work? =
The plugin compares the last mileage that the member entered. When the member also enters the usual distance in a month, it works out the mileage of today.

= Are the intervals right for every vehicle? =
No. They are suggestions that you and your members can change. The manual of the vehicle counts.

== Known limitations ==
* Members need an account on your website.
* WordPress runs scheduled jobs when somebody visits the website. On a very quiet website, set up a real cron job at your host.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.
* No text messages and no push messages.
* Numbers are not converted when you change kilometres to miles.

== Changelog ==
= 1.0.0 =
* First release.
