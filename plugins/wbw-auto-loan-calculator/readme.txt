=== WBW Auto Loan and EMI Calculator – Car Finance Calculator ===
Contributors: webbuilderwordpress
Tags: auto loan calculator, emi calculator, car loan, car dealer, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later

Show car buyers their monthly installment, total interest, full cost and a month-by-month schedule. For dealerships, showrooms and automotive websites.

== Description ==
* Vehicle price, down payment (percent or amount), interest rate, loan term (years or months), taxes and extra fees
* Monthly installment (EMI), loan amount, total interest, total loan repayment and total cost of the vehicle
* Results change as visitors type, with clear messages when a value is not possible
* Monthly schedule: principal, interest and balance left for every month
* Print: a clean page with the result and the schedule, without your theme's header and menus
* 30 currencies, with lakh / crore commas for BDT, INR, PKR and NPR. Visitors can switch currency (amounts are not converted)
* Fees paid at the start or added to the loan
* Your own colours, 5 presets and a live preview in the settings
* [wbw_auto_loan_calculator] shortcode and the "WBW Auto Loan Calculator" block
* Fits sidebars, Elementor columns, tablets and phones. Works with the keyboard and screen readers. Translation ready
* No jQuery on your website, no libraries, no tracking. What visitors type never leaves their browser

Results are estimates. The actual loan terms depend on the lender.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-auto-loan-calculator. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one. Your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

Full tutorial: https://webbuilderwordpress.com/wbw-auto-loan-calculator-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-auto-loan-calculator.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → Auto Loan Calculator: set your currency, interest rate and loan term.
4. Add the "WBW Auto Loan Calculator" block or [wbw_auto_loan_calculator] to a page.

== Shortcode ==
[wbw_auto_loan_calculator price="32000" down="15" rate="6.9" term="60" term_unit="months"]
[wbw_auto_loan_calculator price="3500000" down="1000000" down_type="amount" currency="BDT" switcher="no"]

Options: price, down, down_type (percent / amount), rate, term, term_unit (years / months), fees, currency (code), title (text or none), switcher, show_fees, schedule, print (yes / no).

== Frequently Asked Questions ==
= How is the installment worked out? =
With the standard formula for equal monthly payments: EMI = P × r × (1 + r)^n ÷ ((1 + r)^n − 1). With a 0% rate the loan is divided by the number of months.

= Can each vehicle page have its own price? =
Yes. Put the price in the shortcode: [wbw_auto_loan_calculator price="32000"].

= Does it convert between currencies? =
No. Changing the currency changes the symbol and number format only.

= Can I load it in a popup? =
Yes. If your popup adds the calculator to the page later, run document.dispatchEvent(new Event('wbwln:refresh')) after it opens.

== Known limitations ==
* Interest is fixed for the whole loan and paid monthly. Balloon payments, changing rates and daily interest are not covered.
* Taxes are entered as an amount, not worked out by region.

== Changelog ==
= 1.0.1 =
* Fixed: activating this plugin together with WBW Property Alerts stopped WordPress with an error.
* Your settings, shortcodes, blocks and license key stay as they are.
* For developers: CSS classes and script names now start with wbwln instead of wbwal. The wbwal:refresh event still works.
= 1.0.0 =
* First release.
