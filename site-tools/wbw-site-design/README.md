# WBW Site Design (site tool)

Installed only on webbuilderwordpress.com.

- **Featured images**: every published post without a featured image gets a branded 1200×630 JPEG (title,
  category label, site colours, Inter font). New posts get one when they are published. Older posts are done 6 at a time
  every 5 minutes by WP-Cron. If the title changes, the image is redrawn. An image you set yourself is never replaced.
  Tools → WBW Thumbnails shows how many are left, has a "Make the next 20 now" button and an on/off switch.
- **Grids**: Query Loop grids (blog, archives) and grid-mode Latest Posts blocks show 4 columns on desktop, 3 on tablets
  and 2 on phones. Latest Posts grids are rounded up to a full row (4, 8, …).
- **Product cards**: `[wbw_product_grid type="plugin"]` (or `theme`, `template`, `all`) lists the enabled products of
  WBW Keys → Products, newest tutorial page first. Card image: the tutorial page's featured image, or a drawn one.
  Summary: the page excerpt. Buttons: Download (when WBW Product Files has the ZIP), Details & tutorial, Get your free key.
  Hand-written `<article class="wbwsd-card">` cards between `[wbw_product_grid]` and `[/wbw_product_grid]` join the
  same grid. Put the shortcode in a **Custom HTML** block: the Shortcode block adds `<p>` tags.
- **Categories and finder**: `[wbw_product_grid category="automotive"]`, `[wbw_category_grid exclude="automotive"]` and
  `[wbw_product_finder]`. See "Plugin categories and site search" in `docs/README.md`.
- **Site search**: results for the WBW Orbit Search bar, plugin cards on the search results page, and the keys of the WBW plugins that this website
  uses itself (`OWN` in `class-wbwsd-search.php`).

Fonts: Inter (SIL OFL 1.1), see `fonts/LICENSE-Inter.txt`.
