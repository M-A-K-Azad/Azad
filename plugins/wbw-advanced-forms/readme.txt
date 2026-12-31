=== WBW Advanced Forms for Elementor ===
Contributors: webbuilderwordpress
Tags: elementor, contact form, multi step form, file upload, form builder
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: elementor
Stable tag: 1.0.1
License: GPLv2 or later

Forms with steps, conditions, file uploads, e-mails and saved submissions. Works with Elementor's free version.

== Description ==
Every feature is included. There is no separate Pro version, and Elementor Pro is not needed.

= 18 kinds of fields =
* Text, e-mail, phone, long text, number, slider and web address
* Drop-down, one of several, several checkboxes, star rating and consent checkbox
* Date (with first and last date and closed weekdays), time and file upload
* Hidden fields, texts between the fields, and steps
* Starting values from the address of the page, the page itself or the logged-in user

= Smart forms =
* Several steps with a progress bar, numbers or dots
* Fields, texts and whole steps that appear only under conditions
* Rules such as smallest and largest value, length or a pattern, with your own messages
* Checked in the browser and again on your server

= After sending =
* Any number of e-mails with your own text, also to the visitor, with copy, reply address, files and conditions
* One design for all e-mails, with logo and footer, or your own HTML
* A message, an empty form or another page

= Submissions =
* Saved in the dashboard, with search, filter by form, date and status, and CSV export
* Views, starts and sent forms for each form, and the field where people stopped
* Opening and closing date, and a largest number of submissions

= Connections =
* Webhook (for example Zapier or Make), Google Sheets, HubSpot, Mailchimp and Brevo
* Only with consent, if you want
* Developers can add others with the filter wbwaf_connections

= Spam and safety =
* Hidden trap, time check, blocked words, links limit, limit per visitor, own question or sum
* Cloudflare Turnstile, hCaptcha or Google reCAPTCHA v2, and Akismet
* Uploads: only the file types you choose, checked by content, kept under a random name, downloaded only by administrators

= Privacy =
* Choose after how many days submissions are deleted
* The address (IP) of visitors is not saved unless you turn it on, whole or without its last part
* Works with the tools of WordPress to export and erase personal data
* Counting works without cookies and without personal data

= Three widgets and 10 designs =
* Form, Form in a Window (by button, after some seconds, while scrolling or when leaving) and Submission Counter
* 2 pages and 8 forms to begin with

Tested with Astra, Hello Elementor, Storefront, Twenty Twenty-Four and Twenty Twenty-Five, with Elementor 4.4. Works with the keyboard, and the forms can be sent without JavaScript.

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-advanced-forms. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the forms are hidden, and your submissions and settings are kept.

= External services =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing about your visitors or their submissions is sent there. Privacy policy: https://webbuilderwordpress.com/privacy-policy/

These services are used only if you turn them on:
* Webhook and Google Sheets: the answers go to the address you enter.
* HubSpot (https://legal.hubspot.com/privacy-policy), Mailchimp (https://www.intuit.com/privacy/statement/) and Brevo (https://www.brevo.com/legal/privacypolicy/): the e-mail address and the answers you choose.
* Cloudflare Turnstile (https://www.cloudflare.com/privacypolicy/), hCaptcha (https://www.hcaptcha.com/privacy) or Google reCAPTCHA (https://policies.google.com/privacy): loaded when a visitor begins to fill in a form.
* Akismet (https://automattic.com/privacy/): text, e-mail and IP address of a submission.

Full tutorial: https://webbuilderwordpress.com/wbw-advanced-forms-plugin/

== Installation ==
1. Install and activate Elementor (the free version is enough).
2. Upload the ZIP in Plugins > Add New > Upload Plugin and activate it.
3. Enter your key in Settings > WBW Licenses.
4. Open Forms > Templates and choose a design, or drag the widget "WBW Form" onto a page in Elementor.
5. Publish the page and send a test. It appears under Forms.

== Frequently Asked Questions ==
= No e-mail arrives =
First look under Forms: the submission is saved there and shows what happened to each e-mail. Then send a test under Forms > Settings. Many hosts block simple e-mails, so use an SMTP plugin if the test does not arrive.

= Where are uploaded files kept? =
In a folder with a random name in your uploads folder, under random names without their ending. The folder is closed for web servers that read .htaccess. On other servers, ask your host to close it. Administrators download the files from the submission.

= How do conditions work? =
Give a field a short name, such as topic. In the other field choose "When" and write topic, a comparison and the value. Fields that are hidden are not sent.

= A real message is in the spam list =
Open Forms, choose the status Spam, open the message and click "No spam". The reason is shown there. No e-mail was sent for it, so answer from there.

= I use a cache plugin =
Forms work on cached pages. If a form opens or closes by date, renew the cache at that time.

= What happens if I turn the plugin off? =
The forms are no longer shown. Submissions, files and settings are kept, unless you chose under Settings to delete them with the plugin.

== Changelog ==
= 1.0.1 =
* Fixed: after a key was renewed, the widgets could stay hidden for up to a day. They are now back with the next visit.
* The same for widgets that were switched off and on again.
= 1.0.0 =
* First version
