=== WBW Year Make Model Selector – Vehicle Filter for Parts Shops ===
Contributors: webbuilderwordpress
Tags: year make model, auto parts, vehicle filter, woocommerce, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Year, make, model, trim and engine drop-downs that show the products you listed for that vehicle.

== Description ==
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

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-year-make-model-selector. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the selector and the vehicle question on product pages are hidden, and all vehicles and records are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
The chosen vehicle is remembered only in the browser of the visitor (local storage, key wbw_vehicle) and is never saved on your website. To load the next drop-down and the answers, the browser asks your own website.

Full tutorial: https://webbuilderwordpress.com/wbw-year-make-model-selector-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-year-make-model-selector.zip → Install Now → Activate.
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
