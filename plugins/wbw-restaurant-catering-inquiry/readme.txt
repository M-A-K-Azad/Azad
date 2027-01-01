=== WBW Restaurant Catering Inquiry – Catering Requests and Quotes ===
Contributors: webbuilderwordpress
Tags: catering, restaurant, catering form, event catering, quote
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Catering requests for restaurants: event, guests, budget and menu wishes, packages with an estimate, quotes, deposits and an event overview.

== Description ==
Catering requests on your own website, with the details your kitchen needs and no portal fee. Guests tell you the event, the date, the number of guests, the service, their budget, dietary needs and menu wishes. When they choose one of your packages they see an estimate at once. Your team answers with a quote, keeps the deposit in view and sees every coming event on one page.

* A catering form: kind of event, date, start and end, number of guests, service, address, package, dietary needs, menu wishes, budget, name, company, e-mail and phone
* Services you choose: delivery, delivery with serving staff, pick-up, or at your restaurant. The address is only asked for delivery
* Catering packages with a price per person, the smallest and largest number of guests, what is included, dietary labels and a picture
* A live estimate: guests × price per person, with a delivery fee, a fee for serving staff and a smallest order. The guest also gets it by e-mail
* Rules for dates: days of notice, how far ahead, weekdays without catering, fully booked dates and a limit of events on one day
* The packages as cards on your page, 2, 3 or 4 side by side. "Ask for this package" chooses it in the form
* Inquiries with a status (New, Contacted, Quote sent, Booked, Catered, Not booked), the person who looks after them, a follow-up date, notes, a quoted price and a deposit
* Answer from the dashboard: write the answer, tick "E-mail this answer", and the guest gets it with the date, the guests, the package, the price and the deposit
* Event overview: new inquiries and how long they wait, open quotes, booked events of the next 90 days with their value, and days with more events than you can cater. Printable
* E-mails: new inquiries to your team, a confirmation for the guest, an e-mail to the person you choose, a follow-up reminder, and a reminder some days before each booked event
* Blocks and the shortcodes [wbw_catering_inquiry] and [wbw_catering_packages], also in Elementor and other builders
* Export of inquiries, and import and export of packages, as CSV
* Spam protection without a puzzle, consent text, privacy export and erase, and old inquiries deleted after the months you choose
* Your colours. Works on phones, with the keyboard and with screen readers. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-restaurant-catering-inquiry. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the form and the packages are hidden, and all inquiries and packages are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your guests or their events. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
Inquiries are stored on your own website and only editors and administrators can read them. The plugin sends no marketing: guests get one confirmation, and an answer when you send one. It works with the personal data export and erase tools of WordPress and can delete old inquiries automatically. If you add a WhatsApp number, guests who click that link go to wa.me (WhatsApp).

Full tutorial: https://webbuilderwordpress.com/wbw-restaurant-catering-inquiry-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-restaurant-catering-inquiry.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Catering → Settings: enter the e-mail addresses for new inquiries, your services, the days of notice and your fees.
4. Catering → Packages → Add: Package, with a price per person.
5. Add the "WBW Catering Inquiry" and "WBW Catering Packages" blocks, or [wbw_catering_inquiry] and [wbw_catering_packages], to a page.

== Shortcodes ==
[wbw_catering_inquiry]
[wbw_catering_inquiry kind="Wedding" title="Wedding catering"]
[wbw_catering_inquiry package="Buffet Classic"]
[wbw_catering_packages]
[wbw_catering_packages columns="2" form="https://example.com/catering/"]

[wbw_catering_inquiry] options: title (type none to hide it), kind (kind of event chosen at first), package (name of the package chosen at first).
[wbw_catering_packages] options: title, columns (2, 3 or 4), form (address of the page with the form).

== Frequently Asked Questions ==
= Is the estimate a price the guest must get? =
No. It says "This is an estimate", and you can change that text. The price you send with your answer is the quoted price.

= Can guests ask without a package? =
Yes. They choose "No package: I describe my wishes" and write their menu wishes. Without any package the question is left out.

= How do I stop inquiries for a day? =
Add the date under Catering → Settings → Dates → Fully booked or closed. When as many events are booked on a day as you set, the day is full too.

= Can guests pay a deposit online? =
Not in this plugin. Enter the deposit in the inquiry, send your payment details in the answer, and tick "The deposit is paid" when it arrives.

= What happens when my key is not renewed? =
The plugin is switched off. The form and the packages disappear from your pages. Nothing is deleted, and everything works again with a new key.

== Known limitations ==
* One package for each inquiry. More wishes go in the menu wishes.
* The estimate knows the price per person and three fees. Drinks, rentals and taxes belong in your quote.
* The overview shows the next 90 days.

== Changelog ==
= 1.0.0 =
* First version.
