=== WBW Vehicle Service History Manager – Car Service Records ===
Contributors: webbuilderwordpress
Tags: service history, car maintenance, vehicle, garage, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

A private dashboard for service records with costs, invoices, search, totals, print and CSV export.

== Description ==
A digital service book for every customer: what was done, when, at what mileage, by whom and for how much.

* A private dashboard for every logged-in customer
* Several vehicles for one customer, each with a picture, mileage, registration number and VIN if they like
* Service records with date, mileage, category, workshop, replaced parts, labor cost, parts cost and notes
* Invoices and documents: up to 5 files for one record, JPG, PNG, WEBP or PDF
* Files are in a protected folder and open only for people who may see them
* History by year, the newest record first
* Search by text, category and year
* Total cost with labor and parts, and the cost of each category
* Print the history, or export it as CSV
* Your team can add vehicles and records for customers in the dashboard
* Change the owner of a vehicle or give other users access, only to look or also to change
* Choose which user roles can use it, and how many vehicles one person can save
* Your own service categories
* Works together with the other WBW garage plugins: vehicles can be taken over, and a new mileage is shared
* The WordPress export and erase tools for personal data
* Your own currency sign, kilometres or miles, colours, 5 presets and a preview
* A block and the shortcode [wbw_vehicle_service_history], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-vehicle-service-history. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the dashboard is hidden, and all vehicles, records and files are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your customers or their vehicles. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
Vehicles, service records and files are stored on your own website and belong to one WordPress user. Files are in a protected folder and are opened only through a check of the user. Other customers cannot open them unless an administrator gives them access. Editors and administrators see them in the dashboard. The plugin works with the personal data export and erase tools of WordPress. No outside service is used.

Full tutorial: https://webbuilderwordpress.com/wbw-vehicle-service-history-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-vehicle-service-history.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Add the "WBW Vehicle Service History" block or [wbw_vehicle_service_history] to a page.
4. Let customers register: Settings → General → Membership.
5. Service History → Settings: check the categories and the currency.

== Shortcode ==
[wbw_vehicle_service_history]
[wbw_vehicle_service_history title="My service book"]

Options: title (type none to hide it).

== Frequently Asked Questions ==
= Can customers see the records of others? =
No. They see only their own vehicles, and vehicles to which an administrator gave them access.

= Can my workshop fill in the records? =
Yes. Editors and administrators add them in the dashboard. Or give a workshop user access to a vehicle with the right to change it.

= Where are the invoices stored? =
On your own website, in a folder with a secret name that is closed to the web on servers with .htaccess. Links check the user first.

= How do I save the history as a PDF? =
Choose Print, and then "Save as PDF" in the print window of the browser.

== Known limitations ==
* Customers need an account on your website.
* On servers that do not read .htaccess, such as Nginx, the folder is protected by its secret name. Ask your host to close it if you store sensitive documents.
* The CSV file does not hold the uploaded files.
* One currency for the whole website.

== Changelog ==
= 1.0.0 =
* First release.
