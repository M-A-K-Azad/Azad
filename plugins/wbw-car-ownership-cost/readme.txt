=== WBW Total Car Ownership Cost Calculator – True Cost of a Car ===
Contributors: webbuilderwordpress
Tags: car cost calculator, total cost of ownership, running costs, calculator, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Show what a car really costs: per month, per year, in total and per km or mile, with a cost breakdown and chart.

== Description ==
* Total cost before resale, net cost after resale, cost per year, per month and per km or mile
* Buying: purchase price, resale value, and cash or a loan
* Loan in two ways: enter the interest rate, or enter the monthly payment you already know
* Running costs: insurance, fuel or electricity, maintenance, repairs, registration and tax, parking and tolls
* Visitors switch every running cost on or off, and can leave out buying the car to see running costs only
* Each running cost per month or per year
* Chart of the costs, largest first, and a breakdown table
* 30 currencies, with lakh / crore commas for BDT, INR, PKR and NPR. Visitors can switch currency (amounts are not converted)
* Print: a clean page with the result, chart and breakdown, without your theme's header and menus
* Your own colours, 5 presets and a live preview in the settings
* [wbw_car_ownership_cost] shortcode and the "WBW Total Car Ownership Cost Calculator" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

Results are estimates from the numbers entered. The included prices and costs are examples.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-car-ownership-cost. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-car-ownership-cost-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-car-ownership-cost.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Car Ownership Cost: set the starting values and currency.
4. Add the "WBW Total Car Ownership Cost Calculator" block or [wbw_car_ownership_cost] to a page.

== Shortcode ==
[wbw_car_ownership_cost price="32000" resale="15000" years="6" down_payment="8000" loan_rate="6.5" loan_years="5" fuel="140/month"]
[wbw_car_ownership_cost price="3500000" resale="2200000" pay="cash" insurance="45000" fuel="12000/month" maintenance="40000" repairs="off" registration="30000" parking="3000/month" distance="12000" currency="BDT" switcher="no"]

Options: price, resale, years (1 to 30), pay (cash / loan / payment), down_payment, loan_years, loan_rate (in %, for pay="loan"), loan_payment (per month, for pay="payment"), insurance, fuel, maintenance, repairs, registration, parking (an amount per year, or 100/month, or off), buying (yes / no), distance (per year), distance_unit (km / mi), currency (code), title (text or none), switcher, chart, table, print (yes / no).

If you set only the price, the resale value, down payment and loan payment from your settings keep their share of the price.

== Frequently Asked Questions ==
= How are the results worked out? =
Total cost = purchase price + loan interest + running costs for the years you keep the car. Net cost = total cost − resale value. The cost per year, per month and per km or mile is worked out from the net cost. If the loan runs longer than you keep the car, the rest of the loan is paid off when the car is sold, and only the interest up to that day is counted.

= Why is the loan payment not a cost of its own? =
A loan payment pays back part of the price, which is already counted. Only the interest is an extra cost.

= I already own the car. Can I see the running costs only? =
Yes. Untick "Include the price, loan and resale".

= How do I find the resale value? =
Look at asking prices of the same model at the age your car will be when you sell it.

= Can I load it in a popup? =
Yes. If your popup adds the calculator to the page later, run document.dispatchEvent(new Event('wbwoc:refresh')) after it opens.

== Known limitations ==
* Running costs stay the same every year. Inflation is not included.
* Loan fees and early repayment charges are not included. Add them to the purchase price if you know them.
* Fuel is entered as an amount of money, not worked out from the distance.

== Changelog ==
= 1.0.0 =
* First release.
