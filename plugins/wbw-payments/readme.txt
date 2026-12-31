=== WBW Real Estate Payments – Stripe, PayPal, SSLCommerz, bKash and WooCommerce ===
Contributors: webbuilderwordpress
Tags: payments, stripe, paypal, sslcommerz, bkash, real estate
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Take payments for membership plans, featured listings and listing fees – with verified confirmations, invoices, receipts and a clear history.

== Description ==
* Checkout page with order summary, tax line and payment method choice
* Payment methods: bKash / Nagad / bank transfer (manual, with transaction ID and admin approval), SSLCommerz, Stripe Checkout, PayPal and any WooCommerce payment method
* Test and live mode with separate keys
* A payment counts as paid only when the provider confirms it to the server: signed Stripe webhooks or a Stripe lookup, PayPal capture on the server, the SSLCommerz validation API or WooCommerce's order status – never because the browser says so
* The paid amount and currency are checked; duplicate webhooks are ignored
* Failed and cancelled payments, retry with another method, unpaid payments cancelled after a set time
* Refunds through Stripe, PayPal or WooCommerce, or record a refund made elsewhere
* Printable invoices and receipts (print or save as PDF) with your business details, VAT number and logo
* Receipt emails to customers and payment emails to you
* Status dashboard: money taken this month, a 30-day chart, payments to check, method status
* Transactions list with search and filters, payment details and history
* Log of every step (keys and card details are never logged)
* [wbw_checkout], [wbw_payment_history] and a "Payments" tab in WBW User Accounts
* Used by WBW Real Estate Membership and WBW Featured Property Manager; developers can call wbw_payments_create()

Free. Activate a free key on https://webbuilderwordpress.com/get-license-key/?product=wbw-payments. The key works for one month by default (the site owner sets the length); your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until a new key is added.

Full tutorial: https://webbuilderwordpress.com/wbw-payments-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-payments.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Properties (or Settings) → Payments → Payment methods: switch on the methods you want and paste the test keys.
4. Dashboard → "Make a test payment". When it works, add the live keys and switch to live mode.

== Changelog ==

= 1.0.0 =
* First release.
