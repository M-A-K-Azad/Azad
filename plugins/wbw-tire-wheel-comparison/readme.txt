=== WBW Tire and Wheel Comparison Calculator – Diameter, Speedometer and Ground Clearance ===
Contributors: webbuilderwordpress
Tags: tire size, tyre, wheel, comparison, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Let visitors compare two tire and wheel sizes: the difference in diameter, the speedometer and the ground clearance, with a warning above your own limit.

== Description ==
* Two sizes side by side: original and new. Type them as printed on the tire (225/45R17, P225/45ZR17 91W, LT265/70R17), or enter the width, aspect ratio and rim diameter
* Overall diameter, circumference, sidewall height, tire width, rim and revolutions of both, with the difference
* Diameter difference in mm, inches and percent
* Speedometer: the real speed at any speed shown, in km/h or mph
* Ground clearance change
* A drawing of both tires from the side and the front, on the same ground and at the same scale
* A warning when the diameter differs by more than the limit you set (3% at the start)
* Print: a clean page with the result, without your theme's header and menus
* Your own colours, 5 presets and a live preview in the settings
* [wbw_tire_wheel_comparison] shortcode and the "WBW Tire and Wheel Comparison Calculator" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

The calculator compares sizes only. It does not say that a tire or wheel fits a vehicle or is approved by its maker.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-tire-wheel-comparison. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-tire-wheel-comparison-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-tire-wheel-comparison.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Tire and Wheel Comparison: set the two sizes, the warning limit and your colours.
4. Add the "WBW Tire and Wheel Comparison Calculator" block or [wbw_tire_wheel_comparison] to a page.

== Shortcode ==
[wbw_tire_wheel_comparison original="205/55R16" new="225/45R17"]
[wbw_tire_wheel_comparison original="265/70R17" new="285/70R17" unit="in" speed="60" speed_unit="mph" limit="2"]

Options: original, new (tire sizes), limit (percent), speed, speed_unit (kmh / mph), unit (mm / in), title (text or none), drawing, print (yes / no).

== Frequently Asked Questions ==
= How are the results worked out? =
Overall diameter = rim diameter × 25.4 + 2 × width × aspect ratio ÷ 100. Circumference = diameter × 3.1416. Real speed = speed shown × new diameter ÷ original diameter. Ground clearance changes by half the diameter difference.

= Is the speedometer result exact? =
It is an estimate. It assumes the speedometer is exact with the original tire. Many speedometers show slightly more than the real speed.

= Can visitors change the warning limit? =
No. You set it in the settings, or with limit="2" in a shortcode.

= Can I load it in a popup? =
Yes. If your popup adds the calculator to the page later, run document.dispatchEvent(new Event('wbwtc:refresh')) after it opens.

== Known limitations ==
* Metric sizes only. Inch sizes such as 31x10.50R15 are recognised but not calculated.
* Wheel width, offset, load and speed rating are not compared.
* Accepted values: width 50 to 600 mm, aspect ratio 15 to 110%, rim 4 to 30 inches.
* Differences are worked out before rounding, so the last digit can differ from subtracting the rounded values shown.

== Changelog ==
= 1.0.0 =
* First release.
