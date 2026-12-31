=== WBW Tire Size Calculator – Tire Diameter, Sidewall and Revolutions ===
Contributors: webbuilderwordpress
Tags: tire size, tyre, wheel, calculator, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Turn a tire size such as 225/45R17 into its real measurements: sidewall height, overall diameter, circumference and revolutions per km and mile.

== Description ==
* Type the size as printed on the tire (225/45R17, P225/45ZR17 91W, LT265/70R17, 80/90-17, 315/70R22.5), or enter the width, aspect ratio and rim diameter. Each fills in the other
* Sidewall height, overall diameter and circumference in millimeters and inches
* Revolutions per kilometer and per mile
* A drawing of the tire from the side and the front, to scale, that changes with the size
* A plain explanation of each measurement, with letters that match the drawing
* Clear messages for sizes that cannot be read, values out of range, inch sizes and sizes without an aspect ratio
* Print: a clean page with the result, without your theme's header and menus
* Your own colours, 5 presets and a live preview in the settings
* [wbw_tire_size_calculator] shortcode and the "WBW Tire Size Calculator" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-tire-size-calculator. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-tire-size-calculator-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-tire-size-calculator.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Tire Size Calculator: set the starting size, the unit and your colours.
4. Add the "WBW Tire Size Calculator" block or [wbw_tire_size_calculator] to a page.

== Shortcode ==
[wbw_tire_size_calculator size="205/55R16" unit="in"]
[wbw_tire_size_calculator width="265" ratio="70" rim="17" title="none" explain="no"]

Options: size (for example 225/45R17), or width (mm), ratio (percent) and rim (inches); unit (mm / in), title (text or none), drawing, explain, print (yes / no).

== Frequently Asked Questions ==
= How are the results worked out? =
Sidewall height = width × aspect ratio ÷ 100. Overall diameter = rim diameter × 25.4 + 2 × sidewall height. Circumference = diameter × 3.1416. Revolutions per km = 1,000,000 ÷ circumference in mm; per mile = 1,609,344 ÷ circumference in mm.

= Why does the tire maker list a slightly different number? =
Real tires differ by brand, pressure, load and wear. Under load a tire is a little flatter, so it turns slightly more often than calculated.

= Does it tell visitors which tire fits their car? =
No. It explains a size. Visitors must check the sizes approved for their vehicle.

= Can I load it in a popup? =
Yes. If your popup adds the calculator to the page later, run document.dispatchEvent(new Event('wbwts:refresh')) after it opens.

== Known limitations ==
* Metric sizes only. Inch sizes such as 31x10.50R15 are recognised but not calculated.
* Sizes without an aspect ratio, such as 185R14C, need the ratio from the tire maker.
* Accepted values: width 50 to 600 mm, aspect ratio 15 to 110%, rim 4 to 30 inches.

== Changelog ==
= 1.0.0 =
* First release.
