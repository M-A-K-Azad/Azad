=== WBW Tire Replacement Reminder – Tire Tracker for Cars ===
Contributors: webbuilderwordpress
Tags: tires, reminder, tire rotation, vehicle, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Track every tire with rotations, inspections, replacements and reminders by date and mileage.

== Description ==
Members of your website keep track of their tires and are reminded to inspect, rotate and replace them.

* A private dashboard for every logged-in member
* Several vehicles for one person, each with a picture and mileage
* Every tire on its own: brand, size, position, installation date and mileage, and inspection notes
* Add all four wheels in one step
* Record an inspection with date, mileage, result and a note for one or more tires
* Record a rotation: choose the new position of each tire
* Record a replacement and add the new tires at the same time
* Your own inspection interval for each tire, by date, by mileage or both
* A planned replacement by date or mileage, as chosen with a tire professional
* Badges for overdue and due soon, on every vehicle and tire
* E-mails before the due day, on the due day, and repeats when it is late. Members can switch them off
* The full tire history of a vehicle, also for tires that were replaced
* A printable tire record
* A clear notice that mileage alone does not show whether a tire is safe
* Lists with search, filters and CSV export for your team, and access for other users
* Works together with the other WBW garage plugins: vehicles can be taken over, and a new mileage is shared
* The WordPress export and erase tools for personal data
* Kilometres or miles, your own colours, 5 presets and a preview
* A block and the shortcode [wbw_tire_replacement_reminder], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-tire-replacement-reminder. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the dashboard is hidden, no reminders are sent, and all vehicles and tires are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your members or their vehicles. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
Vehicles and tires are stored on your own website and belong to one WordPress user. Other members cannot open them. Editors and administrators see them in the dashboard. The plugin works with the personal data export and erase tools of WordPress. No outside service is used.

Full tutorial: https://webbuilderwordpress.com/wbw-tire-replacement-reminder-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-tire-replacement-reminder.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Add the "WBW Tire Replacement Reminder" block or [wbw_tire_replacement_reminder] to a page.
4. Let visitors register: Settings → General → Membership.
5. Tire Reminders → Settings: check the suggested inspection interval and the e-mail.

== Shortcode ==
[wbw_tire_replacement_reminder]
[wbw_tire_replacement_reminder title="My tires"]

Options: title (type none to hide it).

== Frequently Asked Questions ==
= Does it tell me when a tire is worn out? =
No. Mileage alone cannot say that. The plugin reminds people to look at their tires and to let a tire professional inspect them.

= Where does the replacement date come from? =
From the member. It is the date or mileage that they, or their tire professional, chose.

= Can I keep winter and summer tires? =
Yes. Give the set that is not on the car the position "In storage", and use "Record a rotation" when you change them.

= Who can see the tires? =
The member who saved them, your editors and administrators, and users to whom an administrator gave access.

== Known limitations ==
* Members need an account on your website.
* "Driven since then" counts the distance of the vehicle since the installation, also when the tire was in storage.
* WordPress runs scheduled jobs when somebody visits the website. On a very quiet website, set up a real cron job at your host.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.

== Changelog ==
= 1.0.0 =
* First release.
