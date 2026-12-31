=== WBW Restaurant Food Ordering – Pickup and Delivery Orders ===
Contributors: webbuilderwordpress
Tags: food ordering, restaurant, delivery, takeaway, online order
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Food orders for pickup and delivery: menu with sizes and extras, delivery areas, order board, kitchen tickets. Paid on the spot, no commission.

== Description ==
Food orders on your own website. No portal, no commission, and guests pay on the spot.

* A menu with sections, photos, labels, allergens and prices
* Sizes with their own prices, choices such as the side dish, and extras with or without a price
* A basket that stays when the guest closes the page, with a wish for each dish
* Pickup, delivery or both, with an optional discount for pickup
* Delivery areas by postcode, postcode range or a list, each with its own fee, smallest order, free delivery from an amount, and extra time
* As soon as possible, or a day and time that the guest chooses
* Your hours for each weekday, also with a break or past midnight, holidays, and a limit of orders for one time
* An order board in the dashboard: new orders appear by themselves, with a sound if you like
* Accept with a time, reject with a reason, ready, on the way, done
* Kitchen tickets for receipt printers and other printers
* Pause the orders or add minutes on a busy evening
* Mark a dish as sold out today with one click. It comes back by itself the next day
* Guests follow their order on a private page, cancel it until you accept it, and order the same again
* E-mails to you and to the guest
* Your own list of ways to pay at pickup and at the door
* Copy your dishes from WBW Restaurant Menu with one click, or import them as CSV
* Order list with search and filters, CSV export, and orders from the phone
* Consent box, automatic deletion of old orders, and the WordPress export and erase tools
* The website calculates every price itself, so nobody can change it in the browser
* Your own texts and colours, 5 presets and a preview
* A block and the shortcode [wbw_food_ordering], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-restaurant-food-ordering. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the menu and the order form are hidden, and your dishes and orders are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your guests or their orders. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
Orders are stored on your own website and only editors and administrators can read them. Each guest gets a secret address that shows only their own order. The basket is kept in the browser of the guest until the order is sent. The plugin works with the personal data export and erase tools of WordPress (by e-mail address) and can delete old orders automatically. If you add a WhatsApp number, guests who click that link go to wa.me (WhatsApp).

Full tutorial: https://webbuilderwordpress.com/wbw-restaurant-food-ordering-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-restaurant-food-ordering.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Food Orders → Settings: choose your currency, enter your hours and who gets the e-mails.
4. Add sections and dishes, and your delivery areas.
5. Add the "WBW Food Ordering" block or [wbw_food_ordering] to a page.
6. Keep Food Orders → Order board open while you take orders.

== Shortcode ==
[wbw_food_ordering]
[wbw_food_ordering kind="pickup" title="Order and collect"]
[wbw_food_ordering section="Pizza, Drinks" columns="2"]

Options: title, kind (pickup or delivery), section (names with commas between them), columns (1 or 2).

== Frequently Asked Questions ==
= Can guests pay online? =
No. Guests pay when they pick up the food or when it arrives. You type which ways to pay you accept.

= Does it need WooCommerce? =
No. The plugin works alone.

= How do I notice a new order? =
The order board shows it within 15 seconds and can play a sound. You also get an e-mail.

= We have no postcodes. Can I still set delivery areas? =
Yes. Choose "A list of your areas" on the Delivery tab. Guests then choose their area by name.

= How do I write choices and extras? =
Choices, one line for each: Side: Fries / Rice / Salad +1.50. Extras, one on each line: Extra cheese: 1.20.

= Who can see the orders? =
Editors and administrators. A guest sees only their own order, with a secret address.

== Known limitations ==
* No online payment, no tips and no coupons.
* Guests cannot change an order after sending it. They cancel it while it is new, or call you.
* Pickup and delivery have the same hours, and a section has no hours of its own.
* An extra costs the same for every size.
* The order board makes a sound only while it is open in a browser. Browsers need one click on the page first.
* Orders without an e-mail address are not found by the WordPress export and erase tools. Delete them in the order list.
* All times are in the time zone of your website.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.

== Changelog ==
= 1.0.0 =
* First release.
