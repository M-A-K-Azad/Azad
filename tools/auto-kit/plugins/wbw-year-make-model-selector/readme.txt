* Drop-downs for year, make, model, trim and engine. Each choice loads the next one
* Shows the products that you listed for the vehicle, under the drop-downs or on the WooCommerce shop page
* The chosen vehicle is remembered in the browser, shown on the page, and cleared with one click
* “Does it fit my vehicle?” on every product page with records: listed as compatible, listed as not compatible, or unverified
* When the answer depends on the trim or the engine, it says so instead of guessing
* Compatibility records with years from and to, trim, engine, status and a note for customers
* Add many vehicles at once in the product itself, one on each line, or import and export CSV files with product name, SKU or number
* Works with WooCommerce products, posts, pages or any other public kind of entry
* Your own texts, colours, 5 presets and a preview
* A block and the shortcode [wbw_ymm_selector], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

The plugin has no vehicle or parts database of its own and never claims that a part is guaranteed to fit. Answers come only from the records that you enter.
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Open a product and add its vehicles in the box "Vehicle compatibility", or use Year Make Model → Import / Export.
4. Add the "WBW Year Make Model Selector" block or [wbw_ymm_selector] to a page.

== Shortcode ==
[wbw_ymm_selector]
[wbw_ymm_selector title="none" results="shop"]

Options: title, results (here: under the drop-downs, shop: on the WooCommerce shop page).

== Frequently Asked Questions ==
= Is a list of vehicles included? =
No. You enter the vehicles for your products, or import them from the list of your supplier.

= What happens when there is no record? =
The customer reads that there is no record and that this does not say whether the part fits.

= Two records say different things. Which one counts? =
The more exact one, for example a record for one engine before a record for all engines. If both are equally exact, the careful answer counts.

= Do I need WooCommerce? =
No. Without it you can use posts, pages or another kind of entry.

== Known limitations ==
* Made for up to about 10,000 compatibility records.
* On the shop page, some shop themes do not show the line with the chosen vehicle. The products are still filtered.
* Products are filtered as a whole, not each variation.

== Changelog ==
= 1.0.0 =
* First release.
