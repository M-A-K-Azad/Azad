=== WBW Engine Displacement Converter – cc, Liters and Cubic Inches ===
Contributors: webbuilderwordpress
Tags: engine displacement, cc to liters, cubic inches, automotive, converter
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Convert engine displacement between cc, liters and cubic inches, or calculate it from bore, stroke and the number of cylinders.

== Description ==
* cc, liters and cubic inches: type one, see all three
* Rounded engine capacity: 1,998 cc is a 2.0 L engine
* Bore and stroke calculator in millimeters or inches, for 1 to 32 cylinders, with the calculation, the size of one cylinder and the bore to stroke ratio
* Always says whether a number was converted or calculated, and that a calculated displacement is not the maker's rated figure
* Table of common engine capacities that highlights the visitor's engine. You choose the capacities
* Your own colours, 5 presets and a live preview in the settings
* [wbw_engine_displacement_converter] shortcode and the "WBW Engine Displacement Converter" block. Each page can show its own engine
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-engine-displacement-converter. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-engine-displacement-converter-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-engine-displacement-converter.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Engine Displacement Converter: set the starting values, the table and your colours.
4. Add the "WBW Engine Displacement Converter" block or [wbw_engine_displacement_converter] to a page.

== Shortcode ==
[wbw_engine_displacement_converter value="350" unit="cuin"]
[wbw_engine_displacement_converter bore="81" stroke="77.4" cylinders="4"]

Options:
* value: the displacement shown first
* unit: cc, l (liters) or cuin (cubic inches)
* bore, stroke: the sizes of a cylinder. The calculator then opens first
* size_unit: mm or in
* cylinders: 1 to 32
* calculator: yes (converter and calculator), no (only the converter), only (only the calculator)
* start: convert or bore, what opens first
* table: yes / no
* capacities: the capacities in the table, for example 1.6, 2.0, 3.0
* title: text or none

== Frequently Asked Questions ==
= How is the rounded capacity worked out? =
To the nearest 0.1 liter, so 1,950 to 2,049 cc is 2.0 L. Engines below 950 cc are usually named in cc, so they are rounded to whole cc.

= Why does the calculated displacement differ from the maker's figure? =
Makers often publish bore and stroke as rounded numbers. Use the maker's figure for registration, tax, insurance and parts.

= Can I load it in a popup? =
Yes. If your popup adds the converter to the page later, run document.dispatchEvent(new Event('wbwed:refresh')) after it opens.

== Known limitations ==
* Piston engines only. Rotary (Wankel) engines are measured in another way.
* Displacements up to 1,000 liters. Bore and stroke up to 1,000 mm.
* Some makers name an engine differently from its rounded size.
* A comma followed by exactly three digits is read as a thousands separator, so 1,998 is one thousand nine hundred ninety-eight.
* Results use a point for decimals and a comma for thousands in every language.

== Changelog ==
= 1.0.0 =
* First release.
