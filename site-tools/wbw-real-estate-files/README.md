# WBW Real Estate Files (site tool)

Installed only on webbuilderwordpress.com. It serves the download ZIPs of the four WBW Real Estate plugins at:

- `/downloads/wbw-property-manager.zip`
- `/downloads/wbw-property-search.zip`
- `/downloads/wbw-property-listings.zip`
- `/downloads/wbw-property-details.zip`

The ZIPs are not stored here. Copy them from `dist/` into `files/` before you zip and upload this plugin.
`files/.htaccess` blocks direct access to the folder. Download counts are kept in the `wbw_ref_downloads` option.

To publish a new version of a real-estate plugin, rebuild its ZIP in `dist/`, copy it into `files/`, bump this
plugin's version, and upload it again (Plugins → Add New → Upload Plugin → Replace current with uploaded).
