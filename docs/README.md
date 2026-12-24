# WBW free plugins: Smart Cart, Orbit Search, Code Snippet, Auto Loan Calculator

Free plugins by WBW (webbuilderwordpress.com). Smart Cart and Orbit Search are rebuilt from the earlier Borno
plugins. Code Snippet is rebuilt from Premium Code Snippet.

| Plugin | Source | Install ZIP | Tutorial page (draft) |
|--------|--------|-------------|-----------------------|
| WBW Smart Cart 1.1.0 | `plugins/wbw-smart-cart/` | `dist/wbw-smart-cart.zip` | webbuilderwordpress.com/?page_id=688 |
| WBW Orbit Search 2.1.0 | `plugins/wbw-orbit-search/` | `dist/wbw-orbit-search.zip` | webbuilderwordpress.com/?page_id=689 |
| WBW Code Snippet 1.0.0 | `plugins/wbw-code-snippet/` | `dist/wbw-code-snippet.zip` | webbuilderwordpress.com/wbw-code-snippet-plugin/ |
| WBW Auto Loan and EMI Calculator 1.0.0 | `plugins/wbw-auto-loan-calculator/` | `dist/wbw-auto-loan-calculator.zip` | webbuilderwordpress.com/wbw-auto-loan-calculator-plugin/ |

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

**WBW Auto Loan and EMI Calculator** (new, first of the automotive plugins): vehicle price, down payment, rate, term and
fees give the monthly installment, total interest, total cost and a printable monthly schedule. 30 currencies, 5 colour presets,
block and `[wbw_auto_loan_calculator]`. It uses license client 1.1.0: a reminder 5 days before the key ends, then the plugin is
disabled until a new key is added.

The first three need a free WBW key (Settings → WBW Licenses). Activating them deactivates the old versions.

## Steps left on webbuilderwordpress.com

1. **WBW License Server**: add two products, `wbw-smart-cart` (WBW Smart Cart Plugin) and
   `wbw-orbit-search` (WBW Orbit Search Plugin), so the free-key form offers them and `/wp-json/wbw/v1/check` accepts them.
2. **WBW Downloads**: copy `dist/wbw-smart-cart.zip` and `dist/wbw-orbit-search.zip` into
   `wp-content/plugins/wbw-downloads/files/` so `/downloads/wbw-smart-cart.zip` and `/downloads/wbw-orbit-search.zip` work.
3. Publish draft pages 688 and 689, and add both to the Free WordPress Plugins page.

### WBW Auto Loan and EMI Calculator

Live since 24 Dec 2026: download, key form entry, landing page (page 1368) and Free Plugins card.

## How a new plugin is published

1. Put the ZIP in `site-tools/wbw-product-files/files/` together with **every** ZIP already served there, raise its version, upload it (WBW Product Files).
2. Publish the landing page with a featured image and an excerpt.
3. Add the product to `seed_products()` in `site-tools/wbw-license-manager/`, raise `DB_VERSION` and the plugin version, upload it. The key form and the Free Plugins card then show it.
4. Check the download, the key form, the page and the card on the live site.

## Media

- `screenshots/`: 22 screenshots of the admin pages, front end and mobile
- `videos/demo-orbit-search-and-smart-cart.mp4`: 18-second screen recording
- `VIDEO-PROMPTS.md`: prompts for the promo videos (YouTube tutorial, Shorts/Reels/TikTok, feed ad, thumbnails, English and Bangla voice-over)
