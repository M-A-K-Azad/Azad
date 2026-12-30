=== WBW Vehicle Inventory Search – Car Dealer Listings ===
Contributors: webbuilderwordpress
Tags: car dealer, vehicle inventory, car listings, automotive, used cars
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Show the vehicles you sell, with search, filters, sorting, a page for every vehicle and an inquiry form.

== Description ==
* Add vehicles with many pictures, price, earlier price, make, model, year, mileage, condition, fuel type, transmission, drivetrain, body style, colour, stock number and equipment
* Mark vehicles as available, reserved, on order, sold or featured
* Grid and list views, search by words, filters, price, year and mileage ranges, sorting and pages. All of it also works without JavaScript
* A page for every vehicle with a picture gallery, key facts, equipment and an inquiry form
* Inquiries arrive by e-mail and in your dashboard, with a status, your own notes and CSV export
* CSV import with a check before anything is added, and CSV export
* Your own currency sign, kilometres or miles, colours, 5 presets and a preview
* A block and the shortcode [wbw_vehicle_inventory]
* Works with Elementor and other builders, on phones, with the keyboard and with screen readers. Translation ready
* No outside inventory service, no libraries and no tracking

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-vehicle-inventory-search. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the list and the vehicle pages are hidden, and everything you saved is kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors, vehicles or inquiries. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
If you add a WhatsApp number, visitors who click that link go to wa.me (WhatsApp).

= Privacy =
Inquiries are stored on your own website and only editors and administrators can read them. The plugin works with the personal data export and erase tools of WordPress, and can delete old inquiries automatically.

Full tutorial: https://webbuilderwordpress.com/wbw-vehicle-inventory-search-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-vehicle-inventory-search.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Vehicle Inventory → Settings → Vehicles: currency and distance.
4. Vehicle Inventory → Add: Vehicle.
5. Add the "WBW Vehicle Inventory" block or [wbw_vehicle_inventory] to a page.

== Shortcode ==
[wbw_vehicle_inventory]
[wbw_vehicle_inventory featured="yes" search="no" per_page="4" columns="4"]
[wbw_vehicle_inventory condition="used" sort="price_asc"]

Options: title, make, model, body, condition (new, used, certified, demo), featured (yes, no), search (yes, no), sort (featured, newest, price_asc, price_desc, mileage_asc, year_desc, name), view (grid, list), per_page (1 to 100), columns (1 to 4).

== Frequently Asked Questions ==
= Does it load vehicles from another service? =
No. You add them, or import a CSV file.

= Can customers pay on the page? =
No. They send an inquiry and you answer.

= Why does a filter not appear? =
A filter appears when your vehicles have at least two different values for it.

== Known limitations ==
* Up to 2,000 lines in one CSV file. Pictures are not part of the CSV file.
* Two lists with a search on one page: only the first one can be searched.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.

== Changelog ==
= 1.0.0 =
* First release.
