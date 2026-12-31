=== WBW Garage and My Vehicles Manager – My Garage for Members ===
Contributors: webbuilderwordpress
Tags: garage, my vehicles, car, members, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

A private garage for registered users with vehicles, service history and reminders.

== Description ==
A private garage for the registered users of your website: their vehicles, services and reminders in one place.

* Several vehicles for one user, with make, model, year and trim
* A picture, the mileage, the fuel type and notes for each vehicle
* Registration number and VIN are optional and private. You can switch the VIN off
* A dashboard for every vehicle with its reminders and service history
* Reminders by date, by mileage or both, with badges for overdue and due soon
* E-mails before the due day, on the due day, and repeats when it is late. Users can switch them off
* A reminder that is done goes to the service history by itself
* Service history with date, mileage, cost, notes and the total cost
* Add, edit and delete vehicles, services and reminders
* Shows the entries of WBW Vehicle Maintenance Reminder, WBW Vehicle Service History Manager and WBW Tire Replacement Reminder when they are active
* A new mileage is shared between these plugins, and vehicles can be taken over with one click
* Choose which user roles can use it, and how many vehicles one person can save
* Change the owner of a vehicle or give other users access, only to look or also to change
* Lists with search, filters and CSV export for your team
* The WordPress export and erase tools for personal data
* Your own currency sign, kilometres or miles, colours, 5 presets and a preview
* A block and the shortcode [wbw_my_garage], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-my-garage. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the garage is hidden, no reminders are sent, and everything in it is kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your members or their vehicles. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
Vehicles, services and reminders are stored on your own website and belong to one WordPress user. Other members cannot open them. The registration number and the VIN are optional, and the VIN is never shown to people who only got access. Editors and administrators see the entries in the dashboard. The plugin works with the personal data export and erase tools of WordPress. No outside service is used.

Full tutorial: https://webbuilderwordpress.com/wbw-my-garage-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-my-garage.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Add the "WBW My Garage" block or [wbw_my_garage] to a page.
4. Let visitors register: Settings → General → Membership.
5. My Garage → Settings: check the garage and the e-mail.

== Shortcode ==
[wbw_my_garage]
[wbw_my_garage title="Your cars"]

Options: title (type none to hide it).

== Frequently Asked Questions ==
= Who can see a garage? =
The user it belongs to, your editors and administrators, and users to whom an administrator gave access to a vehicle. The VIN stays hidden from users who only got access.

= Do I need the other WBW plugins? =
No. The garage has its own service history and reminders. The other plugins add more detail when you want it.

= How do the plugins know that it is the same vehicle? =
Make, model and year must be the same. When both have a trim, the trim must be the same too.

= What happens when a user is deleted? =
When WordPress deletes the content of the user, the garage goes too.

== Known limitations ==
* Users need an account on your website.
* Two vehicles with the same make, model, year and trim cannot be told apart by the other WBW plugins.
* WordPress runs scheduled jobs when somebody visits the website. On a very quiet website, set up a real cron job at your host.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.

== Changelog ==
= 1.0.0 =
* First release.
