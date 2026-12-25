=== WBW Vehicle Specification Database – Car Specs Directory ===
Contributors: webbuilderwordpress
Tags: car specs, vehicle database, automotive, csv import, directory
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Keep vehicle specifications in WordPress, with a searchable directory, a page for every vehicle, and CSV import and export.

== Description ==
* Add, edit, duplicate and delete vehicles: make, model, year, trim, engine, displacement, horsepower, torque, transmission, drivetrain, fuel type, fuel economy, exterior and interior dimensions, cargo capacity, safety features, pictures and your own additional specifications
* Only make, model and year are needed. Empty fields are not shown
* Directory with search and filters by make, model and year. It also works without JavaScript
* A page for every vehicle, with a picture gallery, key facts and specification tables
* Featured vehicles: a label, first place in the list, and their own list if you like
* CSV import with a check before anything is added, a template and a report for each line that needs attention. CSV export of every vehicle
* Metric, US or UK units. Change them at any time: saved numbers are converted
* Your own colours, 5 presets and a preview in the settings
* Two blocks and the shortcodes [wbw_vehicle_database] and [wbw_vehicle_specs id="123"]
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No libraries on your website and no tracking

The plugin comes without vehicle data. You enter the specifications, or import them, from a source you trust.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-vehicle-specification-database. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the directory and the vehicle pages are hidden, and your vehicles are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors or your vehicles. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-vehicle-specification-database-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-vehicle-specification-database.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Vehicle Specs → Settings → Units: choose metric, US or UK units.
4. Vehicle Specs → Add vehicle, or Vehicle Specs → Import / Export for a CSV file.
5. Add the "WBW Vehicle Directory" block or [wbw_vehicle_database] to a page.

== Shortcodes ==
[wbw_vehicle_database]
[wbw_vehicle_database featured="yes" columns="4" per_page="4"]
[wbw_vehicle_specs id="123"]

Options of the directory:
* make, model, year: only these vehicles
* featured: yes for featured vehicles only, without the search
* search: yes / no, the search box and the filters
* sort: featured, newest, oldest or name
* per_page: 1 to 100
* columns: 1 to 4
* title: text or none

Options of one vehicle:
* id: the number in the Shortcode column of your vehicle list
* title: text or none
* images: yes / no

== Frequently Asked Questions ==
= Does it include car data? =
No. Vehicle data has owners, and numbers differ by country and year. Enter your own or import a CSV file you may use.

= Which columns does the CSV file need? =
make, model and year. The template has all other columns. A measurement can have its unit in the name, such as length_mm or power_kw.

= Can the import add pictures? =
Yes, pictures that are already in your Media Library. It does not download pictures from other websites.

= Can I add my own fields? =
Use "Additional specifications" for each vehicle. Developers can add fields with the wbwvs_fields filter.

== Known limitations ==
* Up to 1,000 vehicles in one CSV file. Import a longer list in parts.
* A vehicle is recognised by year, make, model and trim, so these four together should be different for each vehicle.
* Two directories with a search on one page: only the first one can be searched.
* Numbers use a point for decimals and a comma for thousands in every language.

== Changelog ==
= 1.0.0 =
* First release.
