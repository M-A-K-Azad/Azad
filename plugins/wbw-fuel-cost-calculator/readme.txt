=== WBW Fuel Cost Calculator – Mileage and Fuel Expense Calculator ===
Contributors: webbuilderwordpress
Tags: fuel cost calculator, mileage calculator, mpg, car, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Show drivers what their fuel costs per day, week, month and year, and per km or mile. Petrol, diesel, CNG and your own fuel types.

== Description ==
* Driving distance per driving day, week or month, in km or miles, with 1 to 7 driving days a week
* Fuel economy in km/L, L/100 km, MPG (US) or MPG (UK), and km/kg or km/m³ for gas
* Fuel price per litre, US gallon, UK gallon, kg or m³
* Monthly and yearly fuel cost, cost per km or mile, and per 100 km or 100 miles
* Table with distance, fuel and cost per driving day, week, month and year
* Petrol, diesel, CNG and LPG included; change them or add your own (up to 8), each with its price and typical economy
* Changing a unit converts the number, so the result stays the same
* 30 currencies, with lakh / crore commas for BDT, INR, PKR and NPR. Visitors can switch currency (amounts are not converted)
* Print: a clean page with the result, without your theme's header and menus
* Your own colours, 5 presets and a live preview in the settings
* [wbw_fuel_cost_calculator] shortcode and the "WBW Fuel Cost Calculator" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

The included fuel prices are examples. Enter the prices in your area.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-fuel-cost-calculator. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-fuel-cost-calculator-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-fuel-cost-calculator.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Fuel Cost Calculator: set your units, fuel prices and currency.
4. Add the "WBW Fuel Cost Calculator" block or [wbw_fuel_cost_calculator] to a page.

== Shortcode ==
[wbw_fuel_cost_calculator distance="30" distance_unit="mi" economy="32" economy_unit="mpg_us" price="3.4" price_unit="gal_us"]
[wbw_fuel_cost_calculator distance="1200" period="month" fuel="Diesel" economy="14" price="105" currency="BDT" switcher="no"]

Options: distance, distance_unit (km / mi), period (day / week / month), days (1 to 7), fuel (name of a fuel type), economy, economy_unit (kml / l100 / mpg_us / mpg_uk), price, price_unit (l / gal_us / gal_uk), currency (code), title (text or none), switcher, table, print (yes / no).

== Frequently Asked Questions ==
= How is the cost worked out? =
Fuel used = distance ÷ fuel economy. Cost = fuel used × fuel price. A year is 52 weeks or 12 months, and a month is one twelfth of a year.

= Does it load today's fuel prices? =
No. You set the prices, and visitors can change them. The plugin makes no price requests.

= Can I add my own fuel? =
Yes, on the Fuel types tab: name, sold by litre / gallon, kg or m³, price and typical economy.

= Can I load it in a popup? =
Yes. If your popup adds the calculator to the page later, run document.dispatchEvent(new Event('wbwfc:refresh')) after it opens.

== Known limitations ==
* One vehicle and one fuel at a time. Electric charging and plug-in hybrids are not covered.
* Fuel economy is an average; city and highway driving are not separated.

== Changelog ==
= 1.0.0 =
* First release.
