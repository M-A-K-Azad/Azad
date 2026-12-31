=== WBW Automotive Unit Converter – Pressure, Torque, Power, Distance and More ===
Contributors: webbuilderwordpress
Tags: unit converter, automotive, tire pressure, torque, horsepower
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Convert the units car owners need: mm and inches, km and miles, kg and lb, liters and gallons, Nm and lb-ft, hp and kW, kPa, bar and PSI, °C and °F.

== Description ==
* Length: millimeters and inches
* Distance: kilometers and miles
* Weight: kilograms and pounds
* Volume: liters, US gallons and UK gallons
* Torque: newton meters and pound-feet
* Power: horsepower, metric horsepower (PS) and kilowatts
* Pressure: PSI, bar and kilopascals
* Temperature: Celsius and Fahrenheit
* The result changes while visitors type. One button swaps the units, another starts again
* Visitors choose 0 to 6 decimals
* The conversion factor under every result, and a list of common values
* Show all categories or only the ones you need
* Your own colours, 5 presets and a live preview in the settings
* [wbw_auto_unit_converter] shortcode and the "WBW Automotive Unit Converter" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-auto-unit-converter. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-automotive-unit-converter-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-auto-unit-converter.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Automotive Unit Converter: set the starting conversion, the categories and your colours.
4. Add the "WBW Automotive Unit Converter" block or [wbw_auto_unit_converter] to a page.

== Shortcode ==
[wbw_auto_unit_converter from="bar" to="psi" value="2.4" decimals="1"]
[wbw_auto_unit_converter categories="torque,power" from="nm" to="lb-ft" title="none"]

Options:
* from, to: mm, in, km, mi, kg, lb, l, gal, gal-uk, nm, lb-ft, hp, kw, ps, psi, bar, kpa, c, f
* value: the number shown first
* decimals: 0 to 6
* categories: length, distance, weight, volume, torque, power, pressure, temperature
* title: text or none
* precision, table: yes / no (the decimals field and the list of common values)

== Frequently Asked Questions ==
= Which horsepower is used? =
"hp" is the mechanical horsepower used in the USA and the UK: 1 hp = 0.7457 kW. "PS" is metric horsepower, which many European and Asian car makers state: 1 PS = 0.7355 kW.

= Can visitors type 1,000 or 2,4? =
Yes. 1,000 is read as one thousand and 2,4 as 2.4. The number that was understood is shown above the result.

= Can I load it in a popup? =
Yes. If your popup adds the converter to the page later, run document.dispatchEvent(new Event('wbwuc:refresh')) after it opens.

== Known limitations ==
* Numbers from 0 to 1,000,000,000. Only temperatures can be negative, down to absolute zero.
* A comma followed by exactly three digits is read as a thousands separator, so 1,500 is one thousand five hundred.
* Results use a point for decimals and a comma for thousands in every language.

== Changelog ==
= 1.0.0 =
* First release.
