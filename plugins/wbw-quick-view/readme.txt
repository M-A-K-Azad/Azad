=== WBW Quick View for WooCommerce ===
Contributors: webbuilderwordpress
Tags: quick view, woocommerce, product popup, lightbox, ajax add to cart
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.4
Stable tag: 1.0.0
License: GPLv2 or later

Shoppers open a product in a popup, choose a variation and add it to the cart without leaving the shop page.

== Description ==
Every feature is included. There is no separate Pro version.

= In the popup =
* Picture gallery with small pictures, arrows and zoom
* Name, price, rating, sale badge, stock status and short description
* Quantity and Add to cart without reloading the page, with a message and links to the cart and checkout
* Variable products: price, stock and picture follow the choice. Grouped and external products work too
* Tabs with description, additional information and latest reviews
* Related products or upsells, which open in the same popup
* Next and previous product of the page, also with the arrow keys
* Colour and image swatches of WBW Variation Swatches and the button of WBW Wishlist, when those plugins are active

= For the store =
* Button on the product picture or beside Add to cart: icon, text or both, five icons or your own picture, colours, size and corners
* Five layouts: picture on the left, on the right or on top, a panel at the side, and full screen
* Sizes, colours, fonts and five animations, with a live preview of the button and the popup
* Every part of the popup can be turned on or off
* Phones have their own layout, sizes and button, a cart button that stays in view, and swiping between products
* Choose the pages and visitors, and make exceptions for categories, single products and sold-out products
* Shortcode, Elementor widget, and links to #wbwqv-12 that open product 12
* Additional CSS, only for administrators
* Export and import of settings
* Works with the keyboard and screen readers. No libraries on your website and no tracking. Translation ready

Tested with Storefront, Astra, Hello Elementor and Twenty Twenty-Five, with Elementor 4, and with high-performance order storage.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-quick-view. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the buttons and the popup are off, and all settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your customers. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-quick-view-plugin/

== Installation ==
1. WooCommerce must be active.
2. Plugins → Add New → Upload Plugin → wbw-quick-view.zip → Install Now → Activate.
3. Paste your free key in Settings → WBW Licenses → Save & check.
4. Open your shop and rest the mouse on a product: the button "Quick view" appears.
5. Change the look under WooCommerce → Quick View.

== Shortcodes ==
[wbw_quick_view id="12"]
[wbw_quick_view id="12" style="text" text="Look closer" icon="search"]

== Frequently Asked Questions ==
= Where does the button appear? =
In the shop, in categories, tags and search results, in related products and in product lists on other pages. Each place can be turned off.

= Does it slow down my shop? =
The popup's content is loaded only when a shopper wants it. With "Start loading when the mouse rests on the button" it begins a moment earlier; you can turn that off.

= Can shoppers still open the product page? =
Yes, with the product's name or picture as before, and with the link in the popup.

= What happens when I delete the plugin? =
Your settings are kept, unless you choose to delete them under Advanced.

== Known limitations ==
* Add-ons that load scripts only on the product page, such as some product option plugins, may not work in the popup. Use the link to the product page for such products, or hide the button there.
* Product videos and 360-degree views of other plugins are not shown.
* Product lists that another plugin loads later get their buttons placed by themselves; if not, call wbwqvRefresh().

== Changelog ==
= 1.0.0 =
* First release.
