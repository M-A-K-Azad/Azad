=== WBW Fuel Economy Converter – km/L, L/100 km, US MPG and UK MPG ===
Contributors: webbuilderwordpress
Tags: mpg, fuel economy, l/100km, automotive, converter
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Convert fuel economy between km/L, L/100 km, US MPG and UK MPG.

== Description ==
* km/L, L/100 km, US MPG and UK MPG: type one, see all four at once
* Swap button that turns the result into the new number, without rounding losses
* Shows the calculation, and explains when a lower or a higher number means less fuel
* Conversion examples in all four units. You choose the values
* Explains the difference between US and UK gallons, with a drawing
* Checks what visitors type and tells them which numbers can be used
* Your own colours, 5 presets and a live preview in the settings
* [wbw_fuel_economy_converter] shortcode and the "WBW Fuel Economy Converter" block. Each page can start with its own value and units
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-fuel-economy-converter. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-fuel-economy-converter-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-fuel-economy-converter.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Fuel Economy Converter: set the starting values, the examples and your colours.
4. Add the "WBW Fuel Economy Converter" block or [wbw_fuel_economy_converter] to a page.

== Shortcode ==
[wbw_fuel_economy_converter value="15" from="kml" to="ukmpg"]
[wbw_fuel_economy_converter examples="20, 30, 40, 50" examples_unit="usmpg"]

Options:
* value: the number shown first
* from, to: kml (km/L), l100km (L/100 km), usmpg (US MPG) or ukmpg (UK MPG)
* table: yes / no, the conversion examples
* examples: the example values
* examples_unit: the unit of the examples
* gallons: yes / no, the difference between US and UK gallons
* title: text or none

== Frequently Asked Questions ==
= Which formulas are used? =
1 mile = 1.609344 km, 1 US gallon = 3.785411784 liters and 1 UK gallon = 4.54609 liters, the exact definitions. L/100 km = 100 ÷ km/L.

= Can I load it in a popup? =
Yes. If your popup adds the converter to the page later, run document.dispatchEvent(new Event('wbwmpg:refresh')) after it opens.

== Known limitations ==
* For liquid fuel. Electric cars (kWh/100 km, MPGe) and gas sold by weight are not included.
* From 0.1 to 10,000 L/100 km, or the same in the other units.
* A comma followed by exactly three digits is read as a thousands separator, so 7,125 is seven thousand one hundred twenty-five.
* Results use a point for decimals and a comma for thousands in every language.

== Changelog ==
= 1.0.0 =
* First release.
