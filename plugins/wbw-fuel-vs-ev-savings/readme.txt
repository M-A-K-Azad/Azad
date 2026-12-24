=== WBW Fuel vs EV Savings Calculator – Petrol or Electric Car Cost Comparison ===
Contributors: webbuilderwordpress
Tags: ev, electric car, fuel cost, savings calculator, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Compare a petrol or diesel car with an electric car: yearly costs, total savings and the break-even point, from the visitor's own numbers.

== Description ==
* Fuel, electricity and maintenance per year for both cars, side by side
* Total running costs and estimated savings over 1 to 30 years
* Break-even point, based on the difference in purchase price
* Chart of the total cost over time, with the break-even point marked
* Savings table, year by year
* Honest results: when the fuel car is cheaper, the calculator says so
* km or miles; km/L, L/100 km, MPG (US) or MPG (UK); fuel price per litre or gallon; kWh/100 km, km/kWh, kWh/100 miles or miles/kWh
* 30 currencies, with lakh / crore commas for BDT, INR, PKR and NPR. Visitors can switch currency (amounts are not converted)
* Print: a clean page with the result, chart and table, without your theme's header and menus
* Your own colours for each car, 5 presets and a live preview in the settings
* [wbw_fuel_vs_ev_savings] shortcode and the "WBW Fuel vs EV Savings Calculator" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

The included prices are examples. Enter the prices in your area.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-fuel-vs-ev-savings. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-fuel-vs-ev-savings-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-fuel-vs-ev-savings.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Fuel vs EV Savings: set the starting values, prices and currency.
4. Add the "WBW Fuel vs EV Savings Calculator" block or [wbw_fuel_vs_ev_savings] to a page.

== Shortcode ==
[wbw_fuel_vs_ev_savings distance="12000" distance_unit="mi" economy="32" economy_unit="mpg_us" fuel_price="3.4" price_unit="gal_us" consumption="3.5" consumption_unit="mikwh" price_difference="6000" years="10"]
[wbw_fuel_vs_ev_savings distance="18000" economy="12" fuel_price="125" electricity_price="12" fuel_maintenance="40000" ev_maintenance="25000" price_difference="800000" currency="BDT" switcher="no"]

Options: distance (per year), distance_unit (km / mi), years (1 to 30), economy, economy_unit (kml / l100 / mpg_us / mpg_uk), fuel_price, price_unit (l / gal_us / gal_uk), fuel_maintenance, consumption, consumption_unit (kwh100km / kmkwh / kwh100mi / mikwh), electricity_price (per kWh), ev_maintenance, price_difference (EV price minus fuel car price; below zero when the EV costs less), currency (code), title (text or none), switcher, chart, table, print (yes / no).

== Frequently Asked Questions ==
= How are the results worked out? =
Fuel per year = distance ÷ fuel economy × fuel price. Electricity per year = distance × energy use × price per kWh. Running cost = energy + maintenance. Break-even = price difference ÷ running cost saved per year. Prices stay the same for the whole period.

= Does it promise that an EV saves money? =
No. It only uses the numbers entered. With cheap fuel, expensive electricity or little driving, the fuel car can cost less, and the calculator says so.

= Are charging losses included? =
Only if they are in the energy use you enter. Add about 10% to the car's own reading.

= Can I load it in a popup? =
Yes. If your popup adds the calculator to the page later, run document.dispatchEvent(new Event('wbwfe:refresh')) after it opens.

== Known limitations ==
* Prices and maintenance stay the same every year.
* Loan interest, insurance, taxes, incentives, battery replacement and resale value are not included. If there is a purchase incentive, take it off the price difference.

== Changelog ==
= 1.0.0 =
* First release.
