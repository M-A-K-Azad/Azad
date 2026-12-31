* Customers choose year, make, model, trim and engine, and enter a part number or a name
* Three clear answers: listed as compatible, listed as not compatible, or unverified, each with an explanation
* When the answer depends on the trim or the engine, it says so instead of guessing
* Your own parts with number, other number, brand, picture and link
* With WooCommerce, products are found by SKU and name, and product pages show “Does it fit my vehicle?”
* Compatibility records with years from and to, trim, engine, status and a note for customers
* Add many vehicles at once in the part itself, or import and export parts, records and vehicles as CSV files
* Without a part number, customers see all parts with a record for their vehicle
* The chosen vehicle is remembered in the browser and cleared with one click
* Your own texts, colours, 5 presets and a preview
* A block and the shortcode [wbw_vehicle_compatibility_checker], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

The plugin has no parts database of its own and never claims that a part is guaranteed to fit. Answers come only from the records that you enter.
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Compatibility → Add: Part, then add its vehicles in the box "Vehicle compatibility". Or use Import / Export.
4. Add the "WBW Vehicle Compatibility Checker" block or [wbw_vehicle_compatibility_checker] to a page.

== Shortcode ==
[wbw_vehicle_compatibility_checker]
[wbw_vehicle_compatibility_checker part="BP-1010"]

Options: title, part (only this part: its number, SKU or name).

== Frequently Asked Questions ==
= Is a parts database included? =
No. You enter your own records, or import the list of your supplier.

= What does "unverified" mean? =
There is no record for this vehicle, or the record has not been verified. The part may fit or not, so the customer should ask.

= Do spaces and dashes in part numbers matter? =
No. BP-1010, BP 1010 and bp1010 find the same part.

= Two records say different things. Which one counts? =
The more exact one, for example a record for one engine before a record for all engines. If both are equally exact, the careful answer counts.

== Known limitations ==
* Made for up to about 10,000 compatibility records.
* WooCommerce variations are checked as one product.

== Changelog ==
= 1.0.0 =
* First release.
