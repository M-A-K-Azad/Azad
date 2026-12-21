# WBW License Manager (site tool)

Installed only on webbuilderwordpress.com. Admin menu: **WBW Keys**.

- **Products & key duration**: every theme, template and plugin with its type, tutorial URL, key duration in days
  (0 = default) and grace days (-1 = default). Empty rows at the bottom add new products.
- **Keys**: search and filter all keys. Extend, expire, revoke, restore or delete a key, or issue one by hand.
- **Defaults & emails**: default duration (30 days), default grace (0), reminder days (5), email on/off and sender name.

Front end: `[wbw_license_form]` on /get-license-key/. A search box filters the product list. It also accepts
`?product=slug` and `&wbw_renew=KEY`, which is what the plugins' "Get a new key" button sends. A renewal for the same
site and email updates the same key.

API: `/wp-json/wbw/v1/check` (POST `license_key`, `product`, `site_url`). It replaces the old WBW License Server's
route but calls the old server for keys it doesn't know yet, and imports those keys with their old expiry date.
After a few weeks, when the Keys tab shows the active sites as migrated, deactivate WBW License Server.

Emails: an hourly cron sends the 5-day reminder and a "your product is now disabled" message.
