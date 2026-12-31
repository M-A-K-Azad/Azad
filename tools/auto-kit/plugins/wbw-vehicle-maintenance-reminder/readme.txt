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
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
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
