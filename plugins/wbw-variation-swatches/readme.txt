=== WBW Variation Swatches for WooCommerce ===
Contributors: webbuilderwordpress
Tags: variation swatches, woocommerce, color swatches, image swatches, product variations
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.4
Stable tag: 1.0.0
License: GPLv2 or later

Turns WooCommerce variation dropdowns into colour, image, label and button swatches, on product pages and in the shop.

== Description ==
Every feature is included. There is no separate Pro version.

* Colour swatches in one or two colours, image swatches, labels and wide buttons
* Dropdowns of variable products become swatches by themselves. Colours with a common name, such as Navy or Coral, are filled in
* Sold-out options and combinations that do not exist are crossed out, struck through, faded or hidden
* The chosen value is shown next to the attribute name
* Circle, square, rounded, pill or your own corners. Own width and height for colours, labels and images
* Border, hover and chosen colours, ring or check mark, and four animations, with a live preview
* Tooltips with the name, the attribute and the picture of the option
* Swatches in the shop, in categories and in related products: the picture and price change, and shoppers add to cart without opening the product
* More than one picture for each variation. WooCommerce 11.1 and newer have their own field for this; the plugin works with it
* "+ more" button for long lists, and one sideways row on phones if you want it
* Own sizes for tablets and phones
* Rules for single products and for categories, and a Swatches tab in each product
* Large products load their variations by AJAX
* Export and import of settings, swatch types and colours
* The shortcode [wbw_variation_swatches] for your own product cards
* Works with the keyboard and with screen readers. Without JavaScript the normal dropdowns stay
* No libraries on your website and no tracking. Translation ready

Tested with Storefront, Astra, Hello Elementor and Twenty Twenty-Five, and with high-performance order storage.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-variation-swatches. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: your store shows the normal WooCommerce dropdowns, and your colours and settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your customers or products. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-variation-swatches-plugin/

== Installation ==
1. WooCommerce must be active.
2. Plugins → Add New → Upload Plugin → wbw-variation-swatches.zip → Install Now → Activate.
3. Paste your free key in Settings → WBW Licenses → Save & check.
4. Open a variable product: its dropdowns are swatches now.
5. Set colours and pictures under Products → Attributes → Configure terms.
6. Change the look under WooCommerce → Variation Swatches.

== Shortcode ==
[wbw_variation_swatches]
[wbw_variation_swatches id="12"]

Without id it uses the product of the card or page it is in.

== Frequently Asked Questions ==
= What happens to my product data? =
Nothing. The plugin works on top of WooCommerce's own dropdowns. Switch it off and they are back.

= How do I keep the dropdown for one attribute? =
Products → Attributes → Edit → Swatch type: Normal dropdown. A single product can have its own choice in its Swatches tab.

= My product has very many variations =
Above the number under Advanced (100 at first) WooCommerce asks the server after each choice. Sold-out options cannot be marked in advance then, and in product lists the swatches open the product page.

== Known limitations ==
* WooCommerce's newer "Add to Cart + Options" block draws its own options and is not changed. The usual Add to Cart form is.
* Product lists that are loaded later by another plugin need one call after loading: wbwswRefresh()
* The export file has no pictures, because they belong to one website.

== Changelog ==
= 1.0.0 =
* First release.
