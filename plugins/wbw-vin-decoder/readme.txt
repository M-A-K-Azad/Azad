=== WBW VIN Decoder Integration – Decode a VIN on Your Website ===
Contributors: webbuilderwordpress
Tags: vin decoder, vin check, vehicle data, car dealer, automotive
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later

Visitors enter a VIN and see make, model, year and technical details from the decoding service that you choose.

== Description ==
* A field for the 17-character VIN. Spaces and dashes are removed, and mistakes such as the letters I, O and Q are explained
* The check digit is calculated, with a clear note when it does not match
* Make, model, model year, manufacturer and technical details from the decoding service
* Decoded details and details that the service does not have are shown apart. Nothing is guessed
* Choose the service yourself: NHTSA vPIC without a key, any other service that answers with JSON, or only the format check
* For another service: address, header and API key, and which details stand where in its answer
* Waiting time, cache, limits per visitor and per hour for the whole website
* A privacy notice that names the service, and a print button
* Your own texts, colours, 5 presets and a preview
* A block and the shortcode [wbw_vin_decoder], also in Elementor and other builders
* Works on phones, with the keyboard, with screen readers and without JavaScript. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-vin-decoder. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the decoder is hidden and your settings are kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
The plugin does not save the VINs that visitors enter. Only without JavaScript the result waits up to 10 minutes on your website, so that the next page can show it. Answers of the service are kept in the cache of your website for the number of days that you choose, without the VIN itself.

= VIN decoding service =
When a visitor sends a VIN, your website sends that VIN to the decoding service chosen in the settings. Nothing is sent before a visitor presses the button, and the address of the visitor is not passed on. At first this is the vPIC service of the US National Highway Traffic Safety Administration (NHTSA), https://vpic.nhtsa.dot.gov/api/, privacy policy: https://www.nhtsa.gov/privacy-policy. You can enter another service or switch decoding off.

Full tutorial: https://webbuilderwordpress.com/wbw-vin-decoder-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-vin-decoder.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. VIN Decoder → Decoding service: choose the service.
4. Add the "WBW VIN Decoder" block or [wbw_vin_decoder] to a page.

== Shortcode ==
[wbw_vin_decoder]
[wbw_vin_decoder title="none"]

Options: title.

== Frequently Asked Questions ==
= Do I need an API key? =
Not for NHTSA vPIC. Other services usually need one.

= Why does my European car show few details? =
NHTSA mainly knows vehicles made for the USA. Choose a service for your region on the Decoding service tab.

= Can visitors see my API key? =
No. Your website asks the service, not the browser of the visitor.

= Does this show accidents, owners or stolen cars? =
No. It shows what a VIN says about how the vehicle was made.

== Known limitations ==
* Another service must answer to a GET request with JSON. Services that need a login with several steps do not work.
* The quality of the details depends on the service.

== Changelog ==
= 1.0.1 =
* Tested with the real NHTSA service.
* The engine size is rounded to one decimal place.
* A wrong check digit is explained once, and messages of the service are shown without their code numbers.

= 1.0.0 =
* First release.
