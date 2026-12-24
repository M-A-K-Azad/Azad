=== WBW Car Depreciation Calculator – Future Car Value Estimate ===
Contributors: webbuilderwordpress
Tags: car depreciation, car value, resale value, calculator, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Show how much value a car loses: value now, future value, loss per year and month, with a chart and a yearly table.

== Description ==
* Estimated value now and at the end of the years the visitor will keep the car
* Average loss per year and per month, total value lost and total depreciation in %
* Two methods: declining balance and straight line
* One rate for every year, or a different rate for each year
* Optional current value: when the real price is known, the forecast starts from it and shows the average loss so far
* Optional distance per year: shows the value lost per km or per mile
* Chart of the value over time and a table, year by year
* 30 currencies, with lakh / crore commas for BDT, INR, PKR and NPR. Visitors can switch currency (amounts are not converted)
* Print: a clean page with the result, chart and table, without your theme's header and menus
* Your own colours, 5 presets and a live preview in the settings
* [wbw_car_depreciation] shortcode and the "WBW Car Depreciation Calculator" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

Results are estimates from the rates entered. They are not market valuations. The included price and rates are examples.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-car-depreciation. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-car-depreciation-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-car-depreciation.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Car Depreciation: set the starting values, rates and currency.
4. Add the "WBW Car Depreciation Calculator" block or [wbw_car_depreciation] to a page.

== Shortcode ==
[wbw_car_depreciation price="32000" age="2" current_value="24500" years="4" rate="14"]
[wbw_car_depreciation price="3500000" age="1" rates="18,14,12,10,10,8" distance="12000" currency="BDT" switcher="no"]

Options: price (when new), age (in years), current_value, years (to keep the car, 1 to 30), method (declining / straight), rate (one rate in %), rates (a rate for each year, for example 20,15,15,10; the last one is used for all later years), distance (per year), distance_unit (km / mi), currency (code), title (text or none), switcher, chart, table, print (yes / no).

== Frequently Asked Questions ==
= How are the results worked out? =
Declining balance: each year the car loses a percentage of its value at the start of that year. Straight line: each year it loses the same percentage of the purchase price, until the value reaches zero. A part of a year counts in proportion. If a current value is entered, the forecast starts from that value.

= Is the result the market price of a car? =
No. It is an estimate from the rates entered. The real price depends on the make, condition, mileage, service history and local demand.

= Which depreciation rate should I use? =
Rates differ by country, make and model. Compare asking prices of the same model at different ages in your area, then set the rates in the settings.

= Does the distance change the value? =
No. It is only used for the value lost per km or mile. For a car that is driven a lot, use a higher rate.

= Can I load it in a popup? =
Yes. If your popup adds the calculator to the page later, run document.dispatchEvent(new Event('wbwcd:refresh')) after it opens.

== Known limitations ==
* Rates are entered by hand; the plugin does not load market prices.
* Inflation, repairs, accidents and changes in demand are not included.

== Changelog ==
= 1.0.0 =
* First release.
