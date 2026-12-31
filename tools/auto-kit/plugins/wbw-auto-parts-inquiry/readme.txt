* Fields for part name, OEM part number, quantity, make and model, year, VIN and additional requirements
* Customers can add up to 4 pictures or PDF documents. Every file is checked and kept in a closed folder
* Inquiries arrive by e-mail and in your dashboard with a status, search, filter and CSV export
* Answer from the dashboard: price, delivery time, valid until and your text go to the customer by e-mail
* Protection against robots without a captcha, and a limit for each visitor per hour
* Privacy notice, consent box, automatic deletion after a number of months, and the WordPress export and erase tools
* Optional WhatsApp link
* Fill in the part from a link or from the shortcode, so every product page can lead to the form
* Leave out fields you do not need. Your own texts, colours, 5 presets and a preview
* A block and the shortcode [wbw_auto_parts_inquiry], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. Parts Inquiries → Settings → E-mail and privacy: enter who gets the inquiries.
4. Add the "WBW Auto Parts Inquiry" block or [wbw_auto_parts_inquiry] to a page.

== Shortcode ==
[wbw_auto_parts_inquiry]
[wbw_auto_parts_inquiry part="Brake pads, front" oem="ABC-123"]

Options: title, part, oem, car. A link with ?wbwqq_part=Mirror&wbwqq_oem=123 behind the address of the page fills in the form too.

== Frequently Asked Questions ==
= Who can open the files that customers send? =
Only editors and administrators who are logged in.

= Can customers pay in the form? =
No. They get a quotation by e-mail and agree the order with you.

= Does it check if a part fits? =
No. You check that before you send the quotation.

== Known limitations ==
* One part for each inquiry. More parts can be described under additional requirements.
* E-mails are sent by WordPress. If they do not arrive, set up an SMTP plugin.
* Large files also need a high enough upload limit on your server.

== Changelog ==
= 1.0.0 =
* First release.
