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
---
== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-qq-slug.zip → Install Now → Activate.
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
