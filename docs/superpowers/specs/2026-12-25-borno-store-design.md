# Borno Stationery redesign

**Goal:** a professional, modern store and blog: four columns on desktop, two on phones, a newsletter in the footer, consistent text sizes, and layouts that can be edited in Elementor.

**Approved design:** the homepage opens as a ruled exercise-book page with large Bangla lettering sitting on the lines beside real products. Everything else is white and quiet, with deep blue as the main colour and the logo's red and yellow as small accents. Bangla menus and buttons; product names stay as written.

**Approaches considered**
1. Edit the block theme's templates and custom CSS. Rejected: not editable in Elementor, and it overwrites the old design.
2. Raw HTML inside Elementor. Rejected by the owner: layouts must be Elementor's own.
3. Elementor containers and widgets, plus a small plugin for live content and for styling WooCommerce and the blog. Chosen: editable, and the old design can be restored with one button.

**Must not change:** products, prices, orders, page addresses.

**Checks:** desktop, tablet and phone; cart, buy now, search, checkout without ordering; the Elementor editor; restore and deactivate.
