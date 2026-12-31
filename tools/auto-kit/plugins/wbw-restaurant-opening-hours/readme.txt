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
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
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
