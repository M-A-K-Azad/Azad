# WBW free plugins: Smart Cart, Orbit Search, Code Snippet, Real Estate Starter Collection

Free plugins by WBW (webbuilderwordpress.com). Smart Cart and Orbit Search are rebuilt from the earlier Borno
plugins. Code Snippet is rebuilt from Premium Code Snippet.

| Plugin | Source | Install ZIP | Tutorial page (draft) |
|--------|--------|-------------|-----------------------|
| WBW Smart Cart 1.1.0 | `plugins/wbw-smart-cart/` | `dist/wbw-smart-cart.zip` | webbuilderwordpress.com/?page_id=688 |
| WBW Orbit Search 2.1.0 | `plugins/wbw-orbit-search/` | `dist/wbw-orbit-search.zip` | webbuilderwordpress.com/?page_id=689 |
| WBW Code Snippet 1.0.0 | `plugins/wbw-code-snippet/` | `dist/wbw-code-snippet.zip` | webbuilderwordpress.com/wbw-code-snippet-plugin/ |
| WBW Property Manager 1.0.0 | `plugins/wbw-property-manager/` | `dist/wbw-property-manager.zip` | webbuilderwordpress.com/wbw-property-manager-plugin/ (live) |
| WBW Property Search and Filter 1.0.0 | `plugins/wbw-property-search/` | `dist/wbw-property-search.zip` | webbuilderwordpress.com/wbw-property-search-plugin/ (live) |
| WBW Property Listings 1.0.0 | `plugins/wbw-property-listings/` | `dist/wbw-property-listings.zip` | webbuilderwordpress.com/wbw-property-listings-plugin/ (live) |
| WBW Property Details Pro 1.0.0 | `plugins/wbw-property-details/` | `dist/wbw-property-details.zip` | webbuilderwordpress.com/wbw-property-details-plugin/ (live) |

## What's new

**WBW Smart Cart**: separate colours for the − and + buttons (background and icon), the quantity number,
the box background and border; Add to Cart and Buy Now colours (gradient or solid, text colour too);
6 presets; live preview; your own button text; How to Use tab. Old `bsc_options` settings are imported on first run.

**WBW Orbit Search**: change any orbit icon (library of 45+ icons in 6 business groups), add up to 40 icons,
upload your own icon or logo, drag to reorder, adjust icon size and orbit speed, brand colours and text,
live preview, How to Use tab.

**WBW Code Snippet**: Gutenberg block, Elementor widget and `[wbw_code]` shortcode with 9 themes, 25 languages,
line numbers and highlighting, window dots and a copy button. It adds a WBW settings page with live preview, theme gallery
and How to Use tab, and converts core Code / Preformatted blocks. Without an active key, snippets show as plain code.
It imports `pcs_settings`, deactivates Premium Code Snippet, and keeps old `pcs/code-snippet` blocks and
`pcs_code_snippet` Elementor widgets rendering.

All three need a free WBW key (Settings → WBW Licenses). Activating them deactivates the old versions.

**WBW Real Estate Starter Collection** (first 4 of the 30 plugins in the real-estate plan):

- **Property Manager**: the `wbw_property` post type with types, Sale / Rent / Lease, statuses, locations and amenities;
  price, bedrooms, size, gallery, floor plans, video, agent contact, automatic Property IDs, CSV import / export and listing expiry.
- **Property Search and Filter**: search form with Buy / Rent tabs, keyword and Property ID search, filters, instant AJAX
  results, sorting, filter chips, shareable search links and a mobile filter drawer.
- **Property Listings**: grid, list, masonry, carousel, featured and compact layouts, badges, WhatsApp / call buttons,
  quick view, load more, sorting and colour settings.
- **Property Details Pro**: 5 single-property layouts, gallery with lightbox, key facts, amenities, video, 360° tour,
  floor plans, OpenStreetMap map, nearby places, agent card with enquiry form, share, print and similar properties.

Search, Listings and Details need Property Manager. Each needs its own free monthly key; the dashboard shows a reminder
5 days before a key expires, then a 7-day grace period.

## Steps left on webbuilderwordpress.com

1. **WBW License Server**: add two products, `wbw-smart-cart` (WBW Smart Cart Plugin) and
   `wbw-orbit-search` (WBW Orbit Search Plugin), so the free-key form offers them and `/wp-json/wbw/v1/check` accepts them.
2. **WBW Downloads**: copy `dist/wbw-smart-cart.zip` and `dist/wbw-orbit-search.zip` into
   `wp-content/plugins/wbw-downloads/files/` so `/downloads/wbw-smart-cart.zip` and `/downloads/wbw-orbit-search.zip` work.
3. Publish draft pages 688 and 689, and add both to the Free WordPress Plugins page.

### Real Estate Starter Collection

1. **WBW License Server**: add four products: `wbw-property-manager` (WBW Property Manager),
   `wbw-property-search` (WBW Property Search and Filter), `wbw-property-listings` (WBW Property Listings) and
   `wbw-property-details` (WBW Property Details Pro). Until then the free-key form does not offer them and
   `/wp-json/wbw/v1/check` rejects their keys. The Free Plugins page already links to `/get-license-key/?product=…` for each.
2. Downloads are live: they are served by the WBW Real Estate Files plugin (`site-tools/wbw-real-estate-files/`),
   which is installed and active on the site.
3. YouTube: upload `docs/videos/wbw-real-estate-tutorial.mp4` (Windsor allows 1 upload a day) with the text in
   `VIDEO-PROMPTS.md` section 17, set the thumbnail, add it to the "Free WordPress Plugins" playlist, then post the Short.
4. TikTok: post `docs/videos/wbw-real-estate-short.mp4` in the TikTok app (the API refuses our domain's URLs).
5. Narration: ElevenLabs ran out of credits, so both videos have captions and music only. The voiceover script is in section 17.

## Media

- `screenshots/`: 22 screenshots of the admin pages, front end and mobile
- `videos/demo-orbit-search-and-smart-cart.mp4`: 18-second screen recording
- `videos/wbw-real-estate-tutorial.mp4` (1:48, 1920×1080) + `wbw-real-estate-tutorial-thumbnail.jpg`
- `videos/wbw-real-estate-short.mp4` (24 s, 1080×1920) + `wbw-real-estate-short-cover.jpg`
- `VIDEO-PROMPTS.md`: prompts for the promo videos (YouTube tutorial, Shorts/Reels/TikTok, feed ad, thumbnails, English and Bangla voice-over)
