=== WBW Restaurant Opening Hours – Open Now and Holidays ===
Contributors: webbuilderwordpress
Tags: opening hours, business hours, open now, restaurant, holidays
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Opening hours with a live “Open now” label, breaks, late nights, last kitchen orders and holidays.

== Description ==
* A label that says “Open now, closes at 22:00” or “Closed, opens tomorrow at 11:30”. It stays right on cached pages and changes by itself
* Several times on one day, for example lunch and dinner with a break
* Hours past midnight, such as 18:00-02:00, and open 24 hours
* Write times your way: 11:30-22:00 or 11:30am-10pm
* Holidays and special days with their own hours, a name and a note, for one day or a longer period
* Last kitchen orders, a number of minutes before you close
* Days with the same hours are put together, for example Monday–Thursday. Today is marked
* The week starts on the day that you chose in WordPress
* Phone button and a link to the map
* Opening hours for search engines (schema.org), with holidays
* CSV import and export for special days
* Your own colours, 5 presets and a preview
* Two blocks and the shortcodes [wbw_opening_hours] and [wbw_open_now], also in Elementor and other builders
* Works on phones, with screen readers and without JavaScript. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-restaurant-opening-hours. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the opening hours are hidden, and everything you saved is kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors or your opening hours. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
The plugin stores nothing about your visitors.
If you fill in an address, visitors who click the map link go to Google Maps. Nothing is loaded from there before that click.

Full tutorial: https://webbuilderwordpress.com/wbw-restaurant-opening-hours-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-restaurant-opening-hours.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Settings → General: check the time zone of your website.
4. Opening Hours → Settings → Hours: type your times for each day.
5. Add the "WBW Opening Hours" block or [wbw_opening_hours] to a page.

== Shortcode ==
[wbw_opening_hours]
[wbw_opening_hours days="today" title="none"]
[wbw_opening_hours together="no" special="no" contact="no"]
[wbw_open_now]

Options of wbw_opening_hours: title, days (week, today), together (yes, no), status (yes, no), special (yes, no), contact (yes, no).
wbw_open_now has no options. It is a small label for a header, a footer or a sidebar.

== Frequently Asked Questions ==
= The label is wrong by some hours. Why? =
Your website has another time zone. Choose your city under Settings → General → Time zone.

= How do I write a break? =
Put a comma between the times: 11:30-14:30, 17:30-22:00

= How do I write a closed day? =
Leave the day empty.

= What happens on a holiday? =
Add it under Opening Hours → Add: Special day. On that date its hours replace the usual ones, also in the label.

= Does it work with a cache plugin? =
Yes. The browser of the visitor works out the label from the hours on the page. A page that stays in a cache for more than two weeks hides the label rather than show a wrong one.

== Known limitations ==
* One set of opening hours for one website.
* The label looks two weeks ahead.

== Changelog ==
= 1.0.0 =
* First release.
