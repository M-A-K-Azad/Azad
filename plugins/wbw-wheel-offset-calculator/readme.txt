=== WBW Wheel Offset Calculator – ET, Inner Clearance and Wheel Position ===
Contributors: webbuilderwordpress
Tags: wheel offset, rim, et, wheel, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Let visitors compare the width and offset (ET) of two wheels: how far the new wheel sticks out and how much inner clearance changes.

== Description ==
* Original and new wheel: width in inches and offset (ET) in mm, also negative. "8.5J" and "ET35" work too
* Outer edge: how far the new wheel sticks out or sits further in
* Inner clearance: how much closer to or further from the suspension and brakes the inner edge sits
* Wheel position: how far the centre of the wheel moves
* Wheel width difference
* Results in millimeters or inches
* A cross-section drawing to scale: both wheels on the same hub, the mounting face, and how far each edge moves
* Print: a clean page with the result, without your theme's header and menus
* Your own colours, 5 presets and a live preview in the settings
* [wbw_wheel_offset_calculator] shortcode and the "WBW Wheel Offset Calculator" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

The calculator compares sizes only. Actual clearance depends on the suspension, brakes, body and tire geometry.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-wheel-offset-calculator. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-wheel-offset-calculator-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-wheel-offset-calculator.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Wheel Offset Calculator: set the two wheels and your colours.
4. Add the "WBW Wheel Offset Calculator" block or [wbw_wheel_offset_calculator] to a page.

== Shortcode ==
[wbw_wheel_offset_calculator original_width="7" original_offset="40" new_width="8" new_offset="30" rim="17"]
[wbw_wheel_offset_calculator new_width="9" new_offset="-12" unit="in" title="none"]

Options: original_width, new_width (inches), original_offset, new_offset (mm), rim (inches, for the drawing), unit (mm / in), title (text or none), drawing, print (yes / no).

== Frequently Asked Questions ==
= How are the results worked out? =
Mounting face to inner edge = width × 25.4 ÷ 2 + offset. Mounting face to outer edge = width × 25.4 ÷ 2 − offset. The results are the differences between the two wheels.

= What does the rim diameter do? =
It makes the drawing match the wheel. It does not change the results.

= Can I load it in a popup? =
Yes. If your popup adds the calculator to the page later, run document.dispatchEvent(new Event('wbwwo:refresh')) after it opens.

== Known limitations ==
* Nominal width is measured between the tire beads. The lips of the rim, the spokes and the tire are not included.
* Both wheels are drawn with the same rim diameter.
* Accepted values: width 3 to 20 inches, offset -150 to 150 mm, rim 4 to 30 inches.
* Differences are worked out before rounding, so the last digit can differ from subtracting the rounded values shown.

== Changelog ==
= 1.0.0 =
* First release.
