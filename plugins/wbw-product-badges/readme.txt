=== WBW Product Badges and Labels for WooCommerce ===
Contributors: webbuilderwordpress
Tags: product badges, sale badge, product labels, woocommerce, discount
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.4
Stable tag: 1.0.0
License: GPLv2 or later

Sale, new, low stock, best seller and your own badges on product pictures, made in a visual designer with live preview.

== Description ==
Every feature is included. There is no separate Pro version.

= Badges =
* On sale, new, featured, sold out, low stock, best seller, and your own text or picture
* The real discount in percent or money, from WooCommerce's regular price and price now. On the product page it follows the variation the shopper chooses
* Several badges on one product, in the order of your list
* Best sellers are counted from paid orders

= Designer =
* Live preview for computer and phone. Drag a badge to its place on the picture
* 12 ready designs, and your own saved designs
* Square, rounded, pill, circle, ribbon, flag, arrow and star
* Colours, two-colour backgrounds, border, shadow, fonts, sizes, spacing and turning
* Pulse, bounce, shake, swing, shine and fade, on hover or all the time
* A warning when a text is hard to read on its background

= Rules =
* Categories with their subcategories, tags, single products, price, discount, stock quantity, and visitors or customers
* A beginning and an end, in the time zone of your website
* Lists only, product pages only, or both
* Each product can have its own badge, or none, under Product data → Badges

= Also =
* Hides your theme's sale badge where your own badges are shown
* Shop, categories, search, related products, product blocks, product pages and the popup of WBW Quick View. Each can be turned off
* Moves aside for the heart of WBW Wishlist and other buttons on the picture
* Shortcode and Elementor widget
* Additional CSS, only for administrators
* Export and import of badges and settings
* Prices and stock are only read, never changed. No tracking. Translation ready

Tested with Storefront, Astra, Hello Elementor and Twenty Twenty-Five, with Elementor 4, and with high-performance order storage.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-product-badges. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the badges are off, and everything you made is kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your customers. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-product-badges-plugin/

== Installation ==
1. WooCommerce must be active.
2. Plugins → Add New → Upload Plugin → wbw-product-badges.zip → Install Now → Activate.
3. Paste your free key in Settings → WBW Licenses → Save & check.
4. Open your shop: products on sale, new, sold out or low in stock have a badge.
5. Change and add badges under WooCommerce → Product Badges.

== Words that become numbers ==
{percent} the discount in percent, {amount} the discount in money, {upto} "Up to" when variations differ, {stock} the number left, {sold} the number sold, {price} the price now.

== Shortcode ==
[wbw_product_badges id="12"]

== Frequently Asked Questions ==
= Which discount does a product with variations show? =
The highest, or the lowest if you choose so under General. When the shopper chooses a variation, the badge shows the discount of that one.

= Why is my low stock badge not shown? =
The product needs a stock quantity (Product data → Inventory → Track stock quantity).

= Does it change my prices? =
No. It only reads them.

= What happens when I delete the plugin? =
Your badges and settings are kept, unless you choose to delete them under Advanced.

== Known limitations ==
* A badge that begins at a set time appears in a cached page only after the cache is renewed. The end works at once.
* Best sellers are counted from the statistics of WooCommerce, at most once an hour, for the 2,000 products that sell most.
* Prices changed by other plugins only in the cart, such as quantity or role discounts, are not known to the badges.
* Product lists that another plugin loads later get their badges placed by themselves; if not, call wbwpbRefresh().

== Changelog ==
= 1.0.0 =
* First release.
