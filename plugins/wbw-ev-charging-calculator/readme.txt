=== WBW EV Charging Cost Calculator – Electric Car Charging Cost and Time ===
Contributors: webbuilderwordpress
Tags: ev charging, electric car, charging cost, calculator, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Show EV drivers what a charge costs, how long it takes and what they pay per 100 km or 100 miles, at home or at a public charger.

== Description ==
* Battery size, battery level now and after charging, charging efficiency and price per kWh
* Charging cost, energy into the battery, electricity from the grid, losses and charging time
* Range added, and the cost per 100 km or 100 miles including charging losses
* Optional time limit: see the level and cost you reach in that time, or the power you need
* Home and public charging presets, each with its price, power and efficiency; change them or add your own (up to 8)
* Energy use in kWh/100 km, km/kWh, kWh/100 miles or miles/kWh
* 30 currencies, with lakh / crore commas for BDT, INR, PKR and NPR. Visitors can switch currency (amounts are not converted)
* Print: a clean page with the result, without your theme's header and menus
* Your own colours, 5 presets and a live preview in the settings
* [wbw_ev_charging_calculator] shortcode and the "WBW EV Charging Cost Calculator" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

The included electricity prices are examples. Enter the prices in your area.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-ev-charging-calculator. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-ev-charging-calculator-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-ev-charging-calculator.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → EV Charging Calculator: set your chargers, prices and currency.
4. Add the "WBW EV Charging Cost Calculator" block or [wbw_ev_charging_calculator] to a page.

== Shortcode ==
[wbw_ev_charging_calculator battery="75" from="10" to="80" charger="Public fast charger (DC)" consumption="3.5" consumption_unit="mikwh"]
[wbw_ev_charging_calculator battery="50" price="12" power="7" currency="BDT" switcher="no"]

Options: battery (kWh), from, to (percent), charger (name of a preset), price (per kWh), power (kW), efficiency (percent), duration (hours), consumption, consumption_unit (kwh100km / kmkwh / kwh100mi / mikwh), currency (code), title (text or none), switcher, details, print (yes / no).

== Frequently Asked Questions ==
= How are the results worked out? =
Energy needed = battery size × (charge to − battery now). Grid electricity = energy needed ÷ charging efficiency. Cost = grid electricity × price per kWh. Time = grid electricity ÷ charging power. The cost per 100 km or miles includes the charging losses.

= Why does my car charge more slowly? =
The car itself may limit the power, cold batteries charge more slowly, and fast charging slows down above about 80%. The calculator uses the same power for the whole charge.

= Does it load live electricity prices? =
No. You set the prices, and visitors can change them. The plugin makes no price requests.

= Can I load it in a popup? =
Yes. If your popup adds the calculator to the page later, run document.dispatchEvent(new Event('wbwev:refresh')) after it opens.

== Known limitations ==
* One price per charge. Day and night tariffs, start fees and parking fees are not covered.
* No list of car models: visitors enter their battery size.

== Changelog ==
= 1.0.0 =
* First release.
