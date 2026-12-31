=== WBW Bolt Pattern Finder – Lug Count, Bolt Circle and PCD Reference ===
Contributors: webbuilderwordpress
Tags: bolt pattern, wheel, pcd, lug, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Explain and look up wheel bolt patterns such as 5x114.3, with a drawing, a measuring guide and your own searchable reference list.

== Description ==
* 3, 4, 5, 6 or 8 bolts
* Choose a size from your list, or enter what you measured: the bolt circle diameter, or the distance between two bolts next to each other
* Millimeters and inches, with the notation in both, for example 5x114.3 and 5x4.5
* A drawing of the bolt circle with both distances marked
* A hint when sizes are easy to mix up, for example 5x114.3 and 5x115
* A guide that explains how to read and measure a bolt pattern
* A searchable reference list that you manage: add, change, delete and search entries, import and export CSV
* Print: a clean page with the result, without your theme's header and menus
* Your own colours, 5 presets and a live preview in the settings
* [wbw_bolt_pattern_finder] shortcode and the "WBW Bolt Pattern Finder" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

A matching bolt pattern alone does not mean that a wheel fits. Hub bore, offset, load rating and other specifications matter too.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-bolt-pattern-finder. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings and your list are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-bolt-pattern-finder-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-bolt-pattern-finder.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Bolt Pattern Finder: set the starting pattern, your reference list and your colours.
4. Add the "WBW Bolt Pattern Finder" block or [wbw_bolt_pattern_finder] to a page.

== Shortcode ==
[wbw_bolt_pattern_finder pattern="5x112"]
[wbw_bolt_pattern_finder pattern="6x5.5" unit="in" title="none" reference="no"]

Options: pattern (for example 5x114.3 or 5x4.5), unit (mm / in), title (text or none), drawing, guide, reference, print (yes / no).

== Reference list ==
The list starts with bolt pattern sizes in common use. They name no vehicles, because that data has to come from you or the vehicle maker.

CSV columns: pattern, vehicle or use, hub bore (mm), thread, note. Commas, semicolons and tabs work. Example:
5x114.3,My wheel shop: model A,60.1,M12x1.5,Front and rear

== Frequently Asked Questions ==
= How is the bolt circle diameter worked out from two neighbouring bolts? =
Bolt circle diameter = distance between their centres ÷ sin(180° ÷ number of bolts).

= Does "Reset all settings" delete my list? =
No. The list is only deleted with the plugin, and only when you choose that on the Reset and data tab.

= Can I load it in a popup? =
Yes. If your popup adds the finder to the page later, run document.dispatchEvent(new Event('wbwbp:refresh')) after it opens.

== Known limitations ==
* The bolts must be spread evenly. Uneven patterns and wheels with 7 or 10 bolts are not covered.
* Bolt circle diameters from 50 to 400 mm.
* A pattern number up to 20 without a unit is read as inches, for example 5x4.5.
* The list holds up to 1,000 entries, and the page contains all of them.
* The centre hole and the size of the bolt holes in the drawing are examples.

== Changelog ==
= 1.0.0 =
* First release.
