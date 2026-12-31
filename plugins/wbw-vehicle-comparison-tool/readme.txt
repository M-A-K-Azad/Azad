=== WBW Vehicle Comparison Tool – Compare Cars Side by Side ===
Contributors: webbuilderwordpress
Tags: car comparison, compare vehicles, automotive, car specs, comparison table
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Visitors choose two to four vehicles and compare them side by side, with differences marked, print and a link to share.

== Description ==
* Visitors search by make, model and year and choose two, three or four vehicles
* Compares price, engine, horsepower, torque, transmission, fuel economy, dimensions, cargo space, safety features and your own additional specifications
* Rows with a difference are marked, and one click shows only the differences
* The highest or lowest number is marked where that means something, such as the lowest price or the most economical car. You choose for which rows
* Replace or remove a vehicle at any time
* Every comparison has its own link to copy or share, and a clean print version
* Uses the vehicles of the free WBW Vehicle Specification Database when it is active. Without it, the plugin has its own list of vehicles
* A "Compare with other vehicles" button on the vehicle pages of that database
* Your own colours, 5 presets and a preview in the settings
* A block and the shortcode [wbw_vehicle_comparison]
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard, with screen readers and without JavaScript. Translation ready
* No libraries on your website and no tracking

The plugin comes without vehicle data. You enter the specifications from a source you trust.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-vehicle-comparison-tool. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the comparison is hidden, and your vehicles are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors or your vehicles. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-vehicle-comparison-tool-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-vehicle-comparison-tool.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Add vehicles in the WBW Vehicle Specification Database, or under Vehicle Compare → Add vehicle.
4. Add the "WBW Vehicle Comparison" block or [wbw_vehicle_comparison] to a page.
5. Vehicle Compare → Settings: choose that page, the rows and the colours.

== Shortcode ==
[wbw_vehicle_comparison]
[wbw_vehicle_comparison ids="12,34" picker="no" title="none"]

* ids: vehicles that are shown first
* picker: no, visitors cannot change the vehicles
* max: 2 to 4
* title: text or none

== Frequently Asked Questions ==
= Do I need the WBW Vehicle Specification Database? =
No. Without it you add vehicles under Vehicle Compare. With it you also get a searchable directory, a page for each vehicle and CSV import.

= Does it include car data? =
No. Vehicle data has owners, and numbers differ by country and year. Enter your own.

= Why is no value marked in a row? =
In your own list, numbers need the same unit for every vehicle, such as 000 hp. A range such as 000–000 is not marked, and neither is a row in which all values are equal. The Rows tab shows which rows are marked at all.

== Known limitations ==
* One comparison in which visitors choose vehicles on each page. More comparisons with picker="no" are fine.
* The own list has no CSV import. The WBW Vehicle Specification Database has one.
* Safety features are compared by their words. Write the same feature in the same way for every vehicle.
* A shared link shows the vehicles as they are now. A vehicle that is no longer published is left out.
* Links made with one source of vehicles do not work with the other source.

== Changelog ==
= 1.0.0 =
* First release.
