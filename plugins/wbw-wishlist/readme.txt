=== WBW Wishlist for WooCommerce ===
Contributors: webbuilderwordpress
Tags: wishlist, woocommerce, favourites, save for later, price drop alert
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.4
Stable tag: 1.0.0
License: GPLv2 or later

Shoppers save products they like, share the list, hear about price drops and buy later. For guests and customers.

== Description ==
Every feature is included. There is no separate Pro version.

= For shoppers =
* A heart, star or bookmark on product pages, in the shop, in categories and in related products. One click saves, another removes, without reloading the page
* A wishlist page with picture, name, price, stock, quantity and Add to cart, or Add all to cart
* Three layouts: table, grid and compact list. Shoppers can switch if you allow it
* The chosen variation, such as Navy in size S, is saved with the product
* Guests keep a wishlist in their browser. After login or registration it moves into the account
* Several wishlists per customer: create, rename, delete and move products between them
* Private, shared by link, or public. Copy the link or share it on Facebook, X, WhatsApp, Telegram, Pinterest or by email
* A note when the price fell since the product was saved
* Emails about price drops and products back in stock, only for customers who tick the box
* Download as a CSV file

= For the store =
* Icon, text, colours, size, corners and animation of the button, with a live preview
* Show or hide the button for a category or a single product
* A counter for menus and headers, and a link in My account
* Statistics: most wanted products, how often they are saved, removed and put in the cart
* Offers to customers who saved a product and agreed to offers, with a coupon code and a check before sending
* CSV files of products, wishlists and contacts who agreed, for your own mailing service
* Three Elementor widgets: wishlist, button and counter
* Export and import of settings
* Works with WordPress' tools to export and erase personal data
* Works with page caches, the keyboard and screen readers. No libraries on your website and no tracking. Translation ready

Tested with Storefront, Astra, Hello Elementor and Twenty Twenty-Five, with Elementor 4, and with high-performance order storage.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-wishlist. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: buttons and wishlists are hidden, no emails are sent, and all wishlists and settings are kept.

= Emails and consent =
Nothing is ticked in advance. Customers choose each kind of email on their wishlist page, and every email has a link that stops them all. Guests get no emails.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your customers or their wishlists. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-wishlist-plugin/

== Installation ==
1. WooCommerce must be active.
2. Plugins → Add New → Upload Plugin → wbw-wishlist.zip → Install Now → Activate.
3. Paste your free key in Settings → WBW Licenses → Save & check.
4. Open your shop: every product has a heart, and the page "Wishlist" is ready.
5. Change the look under WooCommerce → Wishlist.

== Shortcodes ==
[wbw_wishlist]
[wbw_wishlist_button id="12"]
[wbw_wishlist_count text="Wishlist"]
[wbw_wishlist_directory]

== Frequently Asked Questions ==
= Can guests use it? =
Yes. A cookie keeps their wishlist for 30 days after the last change; you can change the number or require an account.

= When are the emails sent? =
Prices and stock are checked once an hour by WordPress' own scheduler. News is collected in one email, and you set how many hours must pass between two of them.

= Who can see a shared wishlist? =
Anyone with the link. It shows the products and the name of the wishlist, not the customer's name or address. Set it back to private and the old link stops working.

= What happens when I delete the plugin? =
Wishlists and settings are kept, unless you choose to delete them under Advanced. The page "Wishlist" stays, because it may hold your own text.

== Known limitations ==
* Emails depend on WordPress' scheduler, which runs when somebody visits your website, and on how your website sends mail.
* Emails to guests are not possible, because they have not given an address.
* Product lists that another plugin loads later get their hearts marked by themselves; if not, call wbwwlRefresh().

== Changelog ==
= 1.0.0 =
* First release.
