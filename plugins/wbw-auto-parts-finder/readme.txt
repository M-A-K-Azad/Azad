=== WBW Auto Parts Finder – Searchable Parts Catalogue ===
Contributors: webbuilderwordpress
Tags: auto parts, parts catalogue, oem number, woocommerce, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

A parts catalogue that customers search by name, OEM number or vehicle, with filters, part pages and inquiries.

== Description ==
* A catalogue with pictures, brand, manufacturer, OEM number, aftermarket number, category, price and availability
* Search by part name or number. Spaces, dots and dashes in numbers do not matter
* Search by vehicle: year, make, model, trim and engine, from your own compatibility records
* Filters for category, brand, availability and price, sorting, pages, grid and list view
* Every result for a vehicle says whether it is listed as compatible, unverified, or depends on the trim or engine
* A page for every part with gallery, details, “Does it fit my vehicle?”, a table of vehicles and an inquiry form
* Inquiries arrive by e-mail and in your dashboard, with a status, your own notes and CSV export
* Import and export parts, vehicles and compatibility records as CSV files, with a check before anything is added
* Optional WooCommerce link: the price of the product, a link to buy it, and the vehicle question on the product page
* Your own currency sign, texts, colours, 5 presets and a preview
* A block and the shortcode [wbw_auto_parts_finder], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

The plugin has no parts database of its own and never invents compatibility. It shows only the parts and records that you enter.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-auto-parts-finder. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the catalogue and the part pages are hidden, and all parts, records and inquiries are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors, parts or inquiries. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
Inquiries are stored on your own website and only editors and administrators can read them. The plugin works with the personal data export and erase tools of WordPress, and can delete old inquiries automatically. The chosen vehicle is remembered only in the browser of the visitor (local storage, key wbw_vehicle). If you add a WhatsApp number, visitors who click that link go to wa.me (WhatsApp).

Full tutorial: https://webbuilderwordpress.com/wbw-auto-parts-finder-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-auto-parts-finder.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Parts Finder → Add: Part, or Parts Finder → Import / Export.
4. Add compatible vehicles in the box "Vehicle compatibility" of each part.
5. Add the "WBW Auto Parts Finder" block or [wbw_auto_parts_finder] to a page.

== Shortcode ==
[wbw_auto_parts_finder]
[wbw_auto_parts_finder category="Brakes"]
[wbw_auto_parts_finder search="no" per_page="4" columns="4"]

Options: title, category, brand, search (yes, no), sort (name, newest, price_asc, price_desc), view (grid, list), per_page (1 to 100), columns (1 to 4).

== Frequently Asked Questions ==
= Is a parts database included? =
No. You enter your own parts, or import the list of your supplier.

= Do I need WooCommerce? =
No. Without it customers send an inquiry. With it you can link a part to a product.

= Which parts appear for a vehicle? =
Parts with a record that says compatible or unverified, each with its label. Parts listed as not compatible are left out.

= Why does a filter not appear? =
A filter appears when your parts have at least two different values for it.

== Known limitations ==
* Made for up to about 5,000 parts and 10,000 compatibility records.
* The price range and the price order use the price typed in the part, not the price of the WooCommerce product.

== Changelog ==
= 1.0.0 =
* First release.
