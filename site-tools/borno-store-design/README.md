# Borno Store Design

The store and blog design for bornostationery.store. Install it only there. It needs Elementor (the free version is enough) and WooCommerce.

## What is edited where

| Part | Where to edit it |
| --- | --- |
| Homepage | Pages > হোম > Edit with Elementor |
| Header, footer and newsletter, blog intro | Templates > Saved Templates > Borno Header, Borno Footer, Borno Blog Intro |
| Shop, product, category, cart, checkout, account and blog pages | WooCommerce and WordPress templates, styled by `assets/store.css` |

**Appearance > Borno Design** links to all four layouts and has the button that restores the old design or publishes the new one.

## Text sizes (desktop / phone)

| Text | Size |
| --- | --- |
| Homepage headline | 60 / 36 px |
| Page title | 42 / 30 px |
| Section heading | 34 / 25 px |
| Product name | 17 / 15 px |
| Price on a card | 20 / 18 px |
| Post title on a card | 18 / 16 px |
| Body text | 17 / 16 px, blog posts 18 / 17 px |
| Small text | 15 / 14 px |
| Buttons | 17 / 16 px, on product cards 15 px |

In Elementor layouts these are the widgets' own typography settings.

## How it works

- The old design is not overwritten. The plugin replaces the header, footer and old custom CSS while a page is being built, and the new homepage is a page of its own. The old homepage becomes the draft `home-old-design`.
- Deactivating the plugin brings the old design back. Activating it again brings the new one back.
- Version 1.0.0 installed the layouts as a private preview (`?bsd_preview=<key>`, linked from Appearance > Borno Design). Version 1.0.1 published them on 25 December 2026, through `BSD_PUBLISH_ON_UPDATE`. Set that to `false` in the next release, so that an update never publishes a design the owner has restored away from.
- A layout that was edited in Elementor is never replaced by an update.
- The newsletter form is Jetpack's subscription form.
- Borno Smart Cart and Borno Orbit Search keep working as they are; `assets/smart-cart.js` and `assets/store.css` only change their look and labels.

The font is Anek Bangla (SIL Open Font License, see `fonts/`), served from the site itself.
