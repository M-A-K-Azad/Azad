=== WBW Vehicle Dimension Converter – Car Sizes in mm, cm, m, Inches and Feet ===
Contributors: webbuilderwordpress
Tags: car dimensions, converter, wheelbase, automotive, comparison
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later

Convert the length, width, height, wheelbase, ground clearance and cargo volume of a vehicle into every common unit, and compare two vehicles.

== Description ==
* Length, width, height, wheelbase and ground clearance in millimeters, centimeters, meters, inches and feet
* Cargo volume in liters and cubic feet
* All results in clear tables that change while visitors type. On phones each measurement becomes its own box
* Optional comparison of two vehicles: the difference in units and percent, also when their sizes are given in different units
* A drawing that explains what is measured
* Show all measurements or only the ones you need
* Your own colours, 5 presets and a live preview in the settings
* [wbw_vehicle_dimension_converter] shortcode and the "WBW Vehicle Dimension Converter" block. Each page can show its own vehicle
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-vehicle-dimension-converter. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-vehicle-dimension-converter-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-vehicle-dimension-converter.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Vehicle Dimension Converter: set the starting sizes, the measurements and your colours.
4. Add the "WBW Vehicle Dimension Converter" block or [wbw_vehicle_dimension_converter] to a page.

== Shortcode ==
[wbw_vehicle_dimension_converter name="My van" length="5000" width="1900" height="1950" cargo="6000"]
[wbw_vehicle_dimension_converter unit="in" volume="ft3" compare="yes" fields="length,width,height"]

Options:
* length, width, height, wheelbase, clearance, cargo: sizes of the first vehicle. As soon as one size is given, no example sizes are filled in
* length2, width2, height2, wheelbase2, clearance2, cargo2: sizes of the second vehicle
* name, name2: names of the vehicles
* unit: mm, cm, m, in, ft
* volume: l or ft3
* compare: yes (open), no (visitors can open it), never (not offered)
* fields: the measurements to show
* title: text or none
* guide: yes / no (the drawing)

== Frequently Asked Questions ==
= Does it contain the sizes of real cars? =
No. Vehicle data has to come from you or the vehicle maker. The sizes shown first are examples, and you can change them.

= What happens when a visitor changes the unit? =
The vehicle stays the same size, so the numbers are converted: 4500 mm becomes 177.17 in.

= Can I load it in a popup? =
Yes. If your popup adds the converter to the page later, run document.dispatchEvent(new Event('wbwvd:refresh')) after it opens.

== Known limitations ==
* Sizes up to 100 meters and cargo volumes up to 1,000,000 liters.
* Feet are shown and typed as decimals (14.76 ft), not as feet and inches.
* A comma followed by exactly three digits is read as a thousands separator, so 4,500 is four thousand five hundred.
* Results use a point for decimals and a comma for thousands in every language.

== Changelog ==
= 1.0.1 =
* Fixed: words in the head of the result table could break in the middle.

= 1.0.0 =
* First release.
