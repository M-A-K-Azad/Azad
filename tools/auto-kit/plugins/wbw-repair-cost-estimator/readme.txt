* Repair services with name, category, labour cost, parts from and to, working time and description
* Vehicle types with their own percentage, and services only for some of them
* Visitors choose the vehicle type, a category and one or more services, and see the price range at once
* A table with labour, parts and total for each service, the working time, optional tax and a print button
* Customers ask for an official quotation. It arrives by e-mail and in your dashboard, with status, search and CSV export
* Answer from the dashboard: your price, valid until and your text go to the customer by e-mail
* Change all prices by a percentage with one setting. CSV import and export of the services
* Consent box, protection against robots, automatic deletion, and the WordPress export and erase tools
* Your own currency sign, title, note, colours, 5 presets and a preview
* A block and the shortcode [wbw_repair_cost_estimator], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

Every estimate is marked as preliminary, not as a confirmed quotation. There are no ready-made prices in the plugin: you enter the prices of your garage.
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Repair Estimator → Settings: currency and vehicle types.
4. Repair Estimator → Add: Repair service, or use the CSV import.
5. Add the "WBW Repair Cost Estimator" block or [wbw_repair_cost_estimator] to a page.

== Shortcode ==
[wbw_repair_cost_estimator]
[wbw_repair_cost_estimator category="Brakes" form="no"]

Options: title, category (only this category), form (yes, no).

== Frequently Asked Questions ==
= Are repair prices included? =
No. Prices differ in every country and garage, so you enter your own.

= How is the range worked out? =
Labour with the lowest parts price, up to labour with the highest parts price, multiplied by the percentage of the vehicle type.

= Is the estimate binding? =
No. It is always shown as a preliminary estimate. You send the official quotation yourself.

== Known limitations ==
* Up to 1,000 services, and up to 2,000 lines in one CSV file.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.

== Changelog ==
= 1.0.0 =
* First release.
