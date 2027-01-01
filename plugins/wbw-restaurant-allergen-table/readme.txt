=== WBW Restaurant Allergen Table – Allergen Chart for Your Menu ===
Contributors: webbuilderwordpress
Tags: allergens, allergen chart, allergen matrix, restaurant, food allergy
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

An allergen chart of all your dishes: contains and may contain traces, a filter for guests and a print version.

== Description ==
Show your guests which dishes contain the 14 main allergens, and which may contain traces, in one clear chart. Guests tick their allergies and see at once which dishes they can eat. Print the same chart for a folder at the counter or for the kitchen. With WBW Restaurant Menu, your dishes and their allergens are in the chart straight away.

* The 14 main allergens of EU rule 1169/2011: gluten, crustaceans, eggs, fish, peanuts, soy, milk, tree nuts, celery, mustard, sesame, sulphites, lupin and molluscs
* For each dish: what it contains, what it may contain as traces, "contains none", dietary labels and a short note for guests
* A chart with the dishes in rows and the allergens in columns, grouped by the parts of your menu, with ● and ○ or the words "Yes" and "Traces"
* Only the allergens that are in a dish as columns, or always all 14
* Filter for guests: tick an allergy, and dishes with it are hidden, also dishes with traces when they wish. Works without JavaScript too
* A dish without allergen information shows "Ask us", never an empty row that looks safe
* A list in words for phones: each dish with "Contains" and "May contain traces of"
* A print button and a print layout, with the date of the last change
* Works with WBW Restaurant Menu: its dishes, sections and allergens are used. Add an entry here to give one of them traces or a note
* Overview in the dashboard: dishes that show "Ask us", dishes not checked for months, and the whole chart
* "Last checked" and "Checked by" on each dish, with a reminder after the months you choose
* Blocks and the shortcodes [wbw_allergen_table] and [wbw_allergen_list], also in Elementor and other builders
* Import and export of dishes as CSV
* Your colours. Works on phones, with the keyboard and with screen readers. Translation ready

= License key =
Free. Get a key at https://webbuilderwordpress.com/get-license-key/?product=wbw-restaurant-allergen-table. A key works for one month by default (webbuilderwordpress.com sets the length). Your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until you add one: the allergen chart and the lists are hidden, and everything you saved is kept.

= External service =
To check the key, the plugin sends the license key, the product name and your site address to webbuilderwordpress.com about twice a day, and when you save a key. Nothing else is sent, and nothing about your visitors or your dishes. Privacy policy: https://webbuilderwordpress.com/privacy-policy/
The plugin stores nothing about your visitors. The allergens a guest ticks stay in the browser; without JavaScript they are part of the page address.

Full tutorial: https://webbuilderwordpress.com/wbw-restaurant-allergen-table-plugin/

== Installation ==
1. Plugins → Add New → Upload Plugin → wbw-restaurant-allergen-table.zip → Install Now → Activate.
2. Paste your free key in Settings → WBW Licenses → Save & check.
3. With WBW Restaurant Menu, your dishes are already in the table. Otherwise go to Allergen Table → Add Dish, type the name and tick the allergens.
4. Add the "WBW Allergen Table" block or [wbw_allergen_table] to a page.
5. Allergen Table → Overview shows which dishes still need their allergens.

== Shortcodes ==
[wbw_allergen_table]
[wbw_allergen_table part="Starters, Main courses" columns="all"]
[wbw_allergen_table filter="no" print="no" title="none"]
[wbw_allergen_list]
[wbw_allergen_list part="Desserts"]

[wbw_allergen_table] options: title (type none to hide it), part (parts of the menu, several with commas), columns (used or all), filter (yes or no), print (yes or no).
[wbw_allergen_list] options: title, part.

== Frequently Asked Questions ==
= Do I need WBW Restaurant Menu? =
No. Add your dishes under Allergen Table → Add Dish. With WBW Restaurant Menu, its dishes are used, so you do not type them twice.

= Why does a dish show "Ask us"? =
No allergen is ticked for it, and "Contains none" is not ticked either. The plugin never shows such a dish as free of allergens. Tick its allergens, or "Contains none".

= How do I add traces to a dish of my menu? =
Add a dish here, choose it under "Dish from your menu" and tick the traces. This entry then takes the place of the menu dish in the table.

= Is this legal advice? =
No. The plugin shows what you fill in. You are responsible for the information, and for telling guests about allergens as the law of your country asks.

= What happens when my key is not renewed? =
The plugin is switched off. The chart and the lists disappear from your pages. Nothing is deleted, and everything works again with a new key.

== Known limitations ==
* The 14 allergens are fixed. Other allergens, such as garlic, can go in the note for guests.
* WBW Restaurant Menu has no traces; add an entry here for a menu dish that needs them.
* Up to 1,000 dishes of your own and 2,000 dishes of the menu are shown.

== Changelog ==
= 1.0.0 =
* First version.
