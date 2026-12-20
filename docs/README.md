# WBW free plugins: Smart Cart, Orbit Search, Code Snippet, Footer Builder

Free plugins by WBW (webbuilderwordpress.com). Smart Cart and Orbit Search are rebuilt from the earlier Borno
plugins. Code Snippet is rebuilt from Premium Code Snippet. Footer Builder is new.

| Plugin | Source | Install ZIP | Tutorial page (draft) |
|--------|--------|-------------|-----------------------|
| WBW Smart Cart 1.1.0 | `plugins/wbw-smart-cart/` | `dist/wbw-smart-cart.zip` | webbuilderwordpress.com/?page_id=688 |
| WBW Orbit Search 2.1.0 | `plugins/wbw-orbit-search/` | `dist/wbw-orbit-search.zip` | webbuilderwordpress.com/?page_id=689 |
| WBW Code Snippet 1.0.0 | `plugins/wbw-code-snippet/` | `dist/wbw-code-snippet.zip` | webbuilderwordpress.com/wbw-code-snippet-plugin/ |
| WBW Footer Builder 1.0.0 | `plugins/wbw-footer-builder/` | `dist/wbw-footer-builder.zip` | webbuilderwordpress.com/wbw-footer-builder-plugin/ |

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

**WBW Footer Builder**: replaces the footer of any theme with three rows: an above footer (brand introduction,
social icons, highlights, newsletter, promotion), a primary footer (main navigation, services, resources, contact
information, useful links) and a below footer (copyright, legal links, payment methods, social media). Every item has an
on/off switch and options, and can be dragged to another column or row (up to 6 columns per row). It has brand colours per
row, 8 presets, a live desktop / phone preview, and a phone accordion and back-to-top button. The newsletter saves
sign-ups on the site (CSV export) or posts them to Mailchimp or another service. A master on/off switch lists the theme and
plugin footers it will hide (block themes, Astra, GeneratePress, Kadence, OceanWP, Storefront, Neve, Blocksy, Elementor
Pro, HFE and others) and asks before switching. Nothing is deleted, so switching off brings the old footer back. Without
an active key the above footer row is paused, and the primary and below footer keep working.

All four need a free WBW key (Settings → WBW Licenses). Activating them deactivates the old versions.

## Steps left on webbuilderwordpress.com

1. **WBW License Server**: add two products, `wbw-smart-cart` (WBW Smart Cart Plugin) and
   `wbw-orbit-search` (WBW Orbit Search Plugin), so the free-key form offers them and `/wp-json/wbw/v1/check` accepts them.
2. **WBW Downloads**: copy `dist/wbw-smart-cart.zip` and `dist/wbw-orbit-search.zip` into
   `wp-content/plugins/wbw-downloads/files/` so `/downloads/wbw-smart-cart.zip` and `/downloads/wbw-orbit-search.zip` work.
3. Publish draft pages 688 and 689, and add both to the Free WordPress Plugins page.
4. **WBW Footer Builder**: done: the product `wbw-footer-builder` (WBW Footer Builder Plugin) is in the WBW License Server
   (WBW Licenses → Settings → Products). The key form offers it and `/wp-json/wbw/v1/check` points to its tutorial.
   The ZIP is served at `/downloads/wbw-footer-builder.zip` (copied into `wp-content/plugins/wbw-downloads/files/`),
   and the tutorial page (747) and the Free Plugins page (153) link there. Files in that folder are lost if WBW Downloads
   is ever reinstalled from a ZIP, so copy `dist/wbw-footer-builder.zip` back in that case.
   **WBW Header Builder** (from branch `claude/magical-brahmagupta-ygulce`) is set up the same way: the product
   `wbw-header-builder` is in the licence server, and its ZIP is served at `/downloads/wbw-header-builder.zip`.
   Its videos are posted on the Facebook Page (the tutorial with the English caption, the Short as a Reel with the
   Bangla caption), on Instagram (the Short as two Reels, English and Bangla), on Threads (with the thumbnail) and on LinkedIn
   (the Short; the tutorial was already there).
   **Other connectors:** Windsor can't post to TikTok, so both Shorts went to TikTok @webbuilderwp through Buffer:
   Footer Builder https://tiktok.com/@webbuilderwp/video/7721300222424386837 and Header Builder
   https://tiktok.com/@webbuilderwp/video/7721300298538519829. Pinterest board "Free WordPress Plugins", through Metricool, with
   the tutorial thumbnails: Footer Builder pin https://www.pinterest.es/pin/682084306118107974; Header Builder pin
   https://www.pinterest.es/pin/682084306118108005. Not posted: X (no connector has an
   X account) and the Footer Builder Short on YouTube (daily upload limit; retry scheduled for 00:15 PT on Dec 21).
5. The YouTube tutorial is published at https://www.youtube.com/watch?v=6AnIBlg5ixY (public, custom thumbnail) and embedded
   on page 747. The tutorial is also posted as a native video on the "Web Builder WordPress" LinkedIn page.
   Not yet posted: the Short (`docs/videos/wbw-footer-builder-short.mp4`, no sound), because Windsor's free plan allows
   one YouTube upload a day. On the "Web Builder WordPress" Facebook Page: the tutorial as a video post with the English caption,
   and the Short as a Reel with the Bangla caption. On Instagram (@webbuilderwordpress): the Short as two Reels, one with
   the English caption and one with the Bangla caption. On Threads: the section 19 caption with the tutorial thumbnail.
   Not yet posted: the X and Pinterest captions in VIDEO-PROMPTS.md section 19.

## Media

- `screenshots/`: 22 screenshots of the admin pages, front end and mobile
- `screenshots/footer-builder-*.png`: 15 screenshots of WBW Footer Builder (builder, item options, content, colours,
  phone preview, switch-on dialog, licence, front end, mobile)
- `videos/demo-orbit-search-and-smart-cart.mp4`: 18-second screen recording
- `videos/wbw-footer-builder-*`: YouTube tutorial, Short, thumbnail and Short cover
- `VIDEO-PROMPTS.md`: prompts for the promo videos (YouTube tutorial, Shorts/Reels/TikTok, feed ad, thumbnails, English and Bangla voice-over)
