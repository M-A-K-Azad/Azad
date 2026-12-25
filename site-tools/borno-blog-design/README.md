# Borno Blog Design (site tool)

Installed only on bornostationery.store. Gives its blog the same layout as webbuilderwordpress.com, in the store's green.

- **Grid**: blog and archives show cards, 4 columns on desktop, 3 on tablets, 2 on phones, 12 posts per page.
- **Posts**: header band, cover image, reading time, table of contents, back-to-top button, "আরও পড়ুন" cards.
- **Covers**: PHP's GD cannot join Bengali letters correctly, so covers are drawn in a browser and shipped in `covers/`
  (not in git). WP-Cron gives them to posts without a featured image. New posts get their category's cover.
  An image set by hand is never replaced.
- **Templates**: `templates/*.html` are saved on the site as the Twenty Twenty-Five templates `home`, `archive` and `single`.
  To undo, delete those customizations (the theme's own files come back) and deactivate the plugin.

Build: `node tools/make-covers.js <@fontsource/hind-siliguri>/files covers`, then zip the folder without `tools/`,
`templates/` and `.gitignore`. Font: Hind Siliguri (SIL OFL 1.1).
