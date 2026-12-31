=== WBW Property Map – Interactive Real Estate Map ===
Contributors: webbuilderwordpress
Tags: real estate, property map, map search, openstreetmap, realtor
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later

Show your properties on an interactive map with prices on the markers, a map + list view and "near me" search.

== Description ==
* Price tag markers (৳1.2 Cr, 45 L, $250K …) – featured properties in your accent colour – or coloured pins
* Numbered clusters for busy areas
* List + map layout: hover a card to find its marker, click a marker to find its card; Map / List switch on phones
* "Search this area" after visitors move the map
* "Near me": the visitor's location (only in their browser, after they allow it), a distance circle and km to each property
* Nearby properties map on each property page (replaces the small Details Pro location map)
* Follows WBW Property Search filters on the same page
* Free OpenStreetMap map – no account or API key – plus CARTO light / colourful styles or your own Mapbox style
* [wbw_property_map] and the "WBW Property Map" block
* Leaflet 1.9.4 (BSD-2-Clause) and Leaflet.markercluster 1.5.3 (MIT) are included – nothing is loaded from other CDNs

Needs the free WBW Property Manager plugin. Add latitude and longitude in each property's Location tab.

Free. Activate a free key on https://webbuilderwordpress.com/get-license-key/?product=wbw-property-map. The key works for one month by default (the site owner sets the length); your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until a new key is added.

Full tutorial: https://webbuilderwordpress.com/wbw-property-map-plugin/

== External services ==
Map pictures (tiles) are loaded by the visitor's browser from the map service you choose: OpenStreetMap (https://operations.osmfoundation.org/policies/tiles/, default), CARTO basemaps (https://carto.com/attributions) or Mapbox (https://www.mapbox.com/legal/tos). These services receive the visitor's IP address and the map area being viewed, as with any embedded map. No property data and no location from "Near me" is sent to them.

== Installation ==
1. Install and activate WBW Property Manager.
2. Plugins → Add New → Upload Plugin → wbw-property-map.zip → Install Now → Activate.
3. Paste your free key in Settings → WBW Licenses → Save & check.
4. Add latitude / longitude to your properties (Location tab).
5. Add the "WBW Property Map" block or [wbw_property_map] to a page.

== Changelog ==

= 1.0.1 =
* Fixed: a PHP warning on the settings page while WBW Property Manager was not active.

= 1.0.0 =
* First release.
