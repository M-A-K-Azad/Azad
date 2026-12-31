# WBW Product Files (site tool)

Installed only on webbuilderwordpress.com. Serves `/downloads/{name}.zip` for every WBW theme and plugin
from its `files/` folder (copied from `dist/` when the plugin is zipped; the ZIPs are not stored here).
It runs before the older WBW Downloads, WBW Plugin Files and WBW Real Estate Files plugins, which stay as a fallback
for any name it does not have.

To publish a new version: rebuild the product ZIP in `dist/`, then rebuild and upload this plugin
(Plugins → Add New → Upload Plugin → Replace current with uploaded).
