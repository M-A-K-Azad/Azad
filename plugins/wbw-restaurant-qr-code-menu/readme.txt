=== WBW Restaurant QR Code Menu – Table QR Codes ===
Contributors: webbuilderwordpress
Tags: qr code, qr menu, restaurant, table, contactless menu
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

QR codes for your tables: print cards for every table, short links you can change later, a welcome line with the table name, Wi-Fi codes and scan counts.

== Description ==
QR codes for your tables, made on your own website. Guests scan the code on the table and your menu opens on their phone, with a welcome line for their table.

* A QR code for each table, bar, window poster or flyer, sorted by area
* Print cards for all tables at once on A4: 1 poster, 2 table tents, 4 or 6 cards or 9 stickers on a sheet
* Your name, heading, line under the code and a small line at the bottom of each card
* Short links: change where a code leads at any time, the printed card stays the same
* Codes open your menu, your order page or any other address, such as your reviews
* The table name goes into the address, and the page greets the guest: "Welcome at Table 5"
* Wi-Fi codes: guests join your guest network without typing the password
* Scan counts for each code and day, with a chart of the last 30 days. Only numbers are saved, nothing about the guests
* Your own scans are not counted, and neither are link previews and search robots
* Download each code as SVG for your print shop, in any size and sharp
* Choose the colour of the code and how much damage it survives
* A code can be paused: it then opens your home page
* Finds the page with WBW Restaurant Menu by itself, and works with WBW Restaurant Food Ordering
* Blocks and the shortcodes [wbw_qr_code] and [wbw_qr_welcome], also in Elementor and other builders
* Import and export of codes as CSV
* No other service: the codes are drawn on your website
* Works on phones, with the keyboard and with screen readers. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-restaurant-qr-code-menu. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: printed codes with short links open your home page instead of your menu, and nothing is counted; your codes and settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your guests. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
The QR codes are made on your own website; nothing is sent to another service. When a guest scans a code, the plugin only adds one to a counter for that code and that day. It saves no IP address, no cookie and nothing else about the guest.

Full tutorial: https://webbuilderwordpress.com/wbw-restaurant-qr-code-menu-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-restaurant-qr-code-menu.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. QR Code Menu → Settings → Codes: choose the page with your menu, or let the plugin find it.
4. QR Code Menu → Add QR code: one for each table, for example Table 1, with its area.
5. QR Code Menu → Print codes: choose the codes and the size, then click Print.

== Shortcodes ==
[wbw_qr_code code="Table 5"]
[wbw_qr_code code="this" caption="Open this page on your phone" size="160"]
[wbw_qr_code code="https://example.com/reviews" caption="Tell us how it was"]
[wbw_qr_welcome]

[wbw_qr_code] options: code (the name of one of your codes, "this" for the page it is on, or an address), size (pixels), caption (type none to hide it).
[wbw_qr_welcome] shows the welcome line on a page that is not your menu page or order page.

== Frequently Asked Questions ==
= Do I have to print new codes when my menu page changes? =
No. With short links (on by default) the code opens a short address on your website, which sends the guest on. Choose the new page in the settings and all printed codes follow.

= What happens when my key is not renewed? =
The plugin is switched off. Printed codes with short links then open your home page instead of your menu, and scans are not counted. Nothing is deleted, and everything works again with a new key. If you want codes that never depend on the plugin, turn off short links before you print: the codes then hold the address of your menu page directly.

= Is the code made by an outside service? =
No. The plugin draws the code itself, as SVG. Nothing is sent anywhere.

= What does the plugin save about guests? =
Nothing. A scan adds one to the counter of that code for that day. No IP address, no cookie.

= Which phones can scan the codes? =
Every phone with a camera app made in the last years. Print the codes at least 3 cm wide.

= How do the table tents work? =
Choose "2 table tents". Each sheet has two cards; the top card is upside down, so after folding the sheet in the middle both sides can be read from the table.

== Known limitations ==
* Guests cannot call a waiter or pay through the code; it opens a page.
* Codes hold up to about 200 characters. Short links are always short enough.
* Scans of Wi-Fi codes cannot be counted, because they do not open your website.
* A guest who shares the menu link with a friend brings the table name along. The welcome line only shows names of your own codes.
* Printing in the size of a real A4 sheet works best in Chrome, Edge and Firefox. Choose 100% scale in the print window.

== Changelog ==
= 1.0.0 =
* First version.
