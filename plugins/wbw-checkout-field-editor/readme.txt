=== WBW Checkout Field Editor for WooCommerce ===
Contributors: webbuilderwordpress
Tags: checkout fields, checkout field editor, woocommerce, conditional fields, file upload
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.4
Stable tag: 1.0.0
License: GPLv2 or later

Add, change, hide and reorder checkout fields, with conditions, own sections, file uploads, extra prices and checks of what customers enter.

== Description ==
Every feature is included. There is no separate Pro version.

= Fields =
* Change the label, placeholder, width and order of WooCommerce's own fields, make them optional or required, or turn them off
* Add your own fields: text, long text, number, email, phone, link, drop-down, one of several, several of several, tick box, date, time, colour, file upload, hidden value, heading and note
* Reorder by dragging, also from one section to another. Copy and delete with one click
* Paste a whole list of choices, with prices

= Sections =
* Your own sections with a title and a text, in seven places of the checkout
* A section can have conditions of its own

= Conditions =
* Show or hide a field or a section by the answer in another field, products and categories in the cart, cart total, number of items, country, delivery method, payment method, customer role and more
* All conditions together or any of them. Hidden fields are never required, saved or charged

= Extra prices =
* A fixed amount, a percentage of the products in the cart, or an amount for each unit entered. A minus sign makes it a discount
* Per field or per choice, with or without tax. The total changes at once

= Checks =
* Digits, letters, postcode of the country, or your own pattern with your own message
* Shortest and longest text, lowest and highest number, earliest and latest time, how many choices
* Dates: first and last day, closed weekdays, days off, and a time after which the next day is no longer possible

= File uploads =
* Choose the file types, the size and the number of files
* The content of a file is checked, not only its name
* Files are stored under random names in a folder with a random name and are opened through a link that belongs to the order. Files without an order are deleted after a day

= After the order =
* Answers are shown in the order, in emails, on the thank-you page and in the customer's account, as you choose per field
* Change the answers in the order, and show fields as columns in the list of orders
* Remember a customer's answer for the next order, if you want
* Export and import of all fields and settings
* Tools for personal data: export and erase

= Checkout block =
The newer checkout block of WooCommerce lets plugins add simple fields only. With one click the plugin shows the classic checkout form in its place, with everything listed above. If you keep the block, you can still change labels, required and off of the address fields, and add text, email, phone, number, link, drop-down and tick box fields without price and condition. The order of the block's own fields, sections and uploads need the classic form.

For developers: wbwcf_get( $order, 'field_id' ) returns an answer.

Tested with Storefront, Astra, Hello Elementor and Twenty Twenty-Five, and with WooCommerce 9.0 and 11.4.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-checkout-field-editor. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the checkout goes back to WooCommerce's own fields. Everything you set is kept, and the answers in past orders stay visible.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your customers. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-checkout-field-editor-plugin/

== Installation ==
1. WooCommerce must be active.
2. Plugins → Add New → Upload Plugin → wbw-checkout-field-editor.zip → Install Now → Activate.
3. Paste your free key in Settings → WBW Licenses → Save & check.
4. Open WooCommerce → Checkout Fields, click "Add a field", choose the kind of field and save.

== Changelog ==
= 1.0.0 =
* First release.
