=== WBW Real Estate Core and Integrations ===
Contributors: webbuilderwordpress
Tags: real estate, integrations, smtp, sms, whatsapp
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later

The control centre of the WBW Real Estate suite: one dashboard for all 30 plugins, shared integrations, one brand colour, notifications, roles, system status and a developer API.

== Description ==
* Suite dashboard: all 30 WBW real estate plugins in groups with search, active / not active / not installed, version, days left on each key, duplicate copies and links to tutorials and free downloads
* "Things to fix" list: WBW Property Manager missing, plugins without a valid key, keys ending within 5 days, plugins installed twice, PHP or WordPress too old
* Email for every plugin: sender name and address, SMTP (Gmail, Outlook, Zoho, your host) and a test email
* SMS: Twilio or any local SMS gateway with a web address ({to} and {message}), default country code, test SMS
* WhatsApp: number and default message, [wbw_whatsapp_link] shortcode, optional WhatsApp Cloud API
* Maps keys (Google Maps, Mapbox) and default map centre, payment link and currency, AI provider and key – for add-ons that read them from Core
* Google Analytics 4 and Meta Pixel, with lead events from WBW inquiry, booking, alert and call-back forms and contact events from phone, email and WhatsApp clicks (administrators are not tracked)
* Keys and passwords stored apart, masked in the admin and never sent to the browser
* One brand colour, corner roundness and font for every WBW plugin
* Notification log of the last 50 messages, including emails that failed in any plugin
* Real Estate Manager role for staff
* Loads the same map, 360° or chart library only once when two plugins bring it
* System status with a copyable report for support, and a dashboard widget
* Developer API: wbw_re_is_active, wbw_re_version, wbw_re_get_property, wbw_re_query_properties, wbw_re_send_notification, wbw_re_send_sms, wbw_re_whatsapp_url, wbw_re_integration, wbw_re_setting, wbw_re_user_can, wbw_re_register_extension, and hooks (see DEVELOPERS.md)

Works on its own: WBW Property Manager is not required for Core, but the suite needs it for properties. Free. Activate a free key on https://webbuilderwordpress.com/get-license-key/?product=wbw-real-estate-core. The key works for one month by default (the site owner sets the length); your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the integrations are switched off automatically until a new key is added; the dashboard and system status keep working.

Full tutorial: https://webbuilderwordpress.com/wbw-real-estate-core-plugin/

== Installation ==
1. Upload and activate WBW Real Estate Core and Integrations.
2. Settings → WBW Licenses: add your free key.
3. WBW Real Estate → Dashboard: see which plugins you have, then fill in Integrations and Design.

== Changelog ==
= 1.0.1 =
* Fixed: a PHP notice about translations that were loaded too early.

= 1.0.0 =
* First release.
