=== WBW Side Cart and Floating Cart for WooCommerce ===
Contributors: webbuilderwordpress
Tags: side cart, floating cart, woocommerce, cart drawer, free shipping bar
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.4
Stable tag: 1.0.1
License: GPLv2 or later

A cart that slides in on every page: change quantities, use coupons, see how much is missing for free shipping and go to the checkout.

== Description ==
Every feature is included. There is no separate Pro version.

= For shoppers =
* A floating cart button with the number of products and the subtotal
* The side cart opens after "Add to cart", without reloading the page, on product pages too
* Pictures, chosen variations, prices and savings
* Change the quantity, remove a product and undo it
* Enter a coupon, or use a suggested one with one click
* Write a note to the order. It is filled in at the checkout and saved with the order
* On phones: full screen, panel or sheet from the bottom, closes with a swipe or the Back button

= For your sales =
* Free shipping bar, with the amount from your WooCommerce shipping settings or your own amount
* Product suggestions: cross-sells, bought together in your orders, upsells, related or popular products
* "Only 2 left" when stock is low
* A useful empty cart with popular products

= Design =
* Four layouts: panel at the side, sheet from the bottom, popup and small window
* Four ways to show the products and five kinds of quantity buttons
* Ready-made designs, colours, fonts and sizes with live preview
* Five animations, and a notice instead of opening the side cart if you prefer
* Your own icon, texts and content at the top, at the bottom and in the empty cart
* Developers can bring their own template in the theme

= Rules =
* Hide it on kinds of pages, single pages, addresses or product categories, or show it only at some addresses
* Only for customers or only for visitors, only on computers or only on phones
* Show the button only when something is in the cart, or from a cart value

= Also =
* Elementor widget, shortcode, menu item, and a link that opens the side cart
* Follows changes made on the cart page, in the theme's small cart and in the Mini-Cart block
* Works with the classic and the block checkout. All prices, taxes and coupons are calculated by WooCommerce
* Works with page caches. Shoppers with an empty cart cause no extra request until they open it
* Export and import of settings. No tracking. Translation ready

Tested with Storefront, Astra, Hello Elementor and Twenty Twenty-Five, with Elementor 4, and with WooCommerce 9.0 and 11.4.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-side-cart. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the side cart is off, your store uses its normal cart, and everything you set is kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your customers. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-side-cart-plugin/

== Installation ==
1. Upload the ZIP in Plugins > Add New > Upload Plugin and activate it. WooCommerce must be active.
2. Enter your key in Settings > WBW Licenses.
3. Open WooCommerce > Side Cart and choose a design. Then add a product to the cart in your shop.

== Frequently Asked Questions ==
= The side cart does not open after "Add to cart" =
Look in WooCommerce > Settings > Products. If "Redirect to the cart page after successful addition" is on, WooCommerce opens the cart page instead.

= The bar says free shipping, but the checkout charges shipping =
The bar uses the free shipping method in your WooCommerce shipping zones. If the zone also has other methods, WooCommerce offers all of them and the shopper chooses. With your own amount, the bar only shows a text: set up the free shipping itself in WooCommerce.

= Why is it not on the cart and checkout pages? =
The cart is already there. You can change this under Display rules.

= Can I change the HTML? =
Copy templates/wbw-side-cart-content.php to the folder wbw-side-cart in your theme and change the copy.

== Changelog ==
= 1.0.1 =
* The floating cart button now moves up when a sticky bar, contact button or chat button of another WBW plugin stands in the same corner.

= 1.0.0 =
* First version.
