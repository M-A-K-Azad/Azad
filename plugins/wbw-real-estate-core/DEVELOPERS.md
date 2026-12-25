# WBW Real Estate Core – developer reference

Core is optional. Always check that it is there:

```php
if ( function_exists( 'wbw_re_version' ) ) {
	// Core is active.
}
```

## Functions

| Function | Returns |
| --- | --- |
| `wbw_re_is_active( $slug, $licensed = false )` | `bool` – suite plugin active (and licensed) |
| `wbw_re_version( $slug = '' )` | version of a suite plugin, or of Core |
| `wbw_re_get_property( $id )` | property data array from WBW Property Manager, plus `location_term` when WBW Property Locations is active |
| `wbw_re_query_properties( $filters )` | `[ 'items' => [], 'total' => 0, 'pages' => 0 ]`; filters as `wbw_pm_build_query()` |
| `wbw_re_send_notification( $args )` | `[ 'email' => true|WP_Error, 'sms' => …, 'whatsapp' => … ]` |
| `wbw_re_send_sms( $to, $message )` | `true` or `WP_Error` |
| `wbw_re_whatsapp_url( $message = '', $number = '' )` | `https://wa.me/…` link |
| `wbw_re_integration( $name )` | settings of `maps`, `google_maps`, `mapbox`, `email`, `sms`, `whatsapp`, `payments`, `analytics`, `ai` (keys included – server side only) |
| `wbw_re_setting( $key, $fallback = null )` | one setting that is not a secret |
| `wbw_re_user_can( $user_id = 0 )` | administrator or Real Estate Manager |
| `wbw_re_register_extension( $slug, $args )` | shows an add-on on the dashboard (`name`, `version`, `what`, `url`, `settings`) |

`wbw_re_send_notification()` arguments: `to` (email; default the notification email), `subject`, `message`, `sms` (a number, or `admin` for the owner's number), `whatsapp` (a number; needs the WhatsApp Cloud API), `event` (short name for the log), `html` (bool).

Without a valid Core key, `wbw_re_send_notification()` still sends the email with `wp_mail()`, `wbw_re_integration()` returns an empty array and `wbw_re_send_sms()` returns a `WP_Error`.

## Actions

- `wbw_re_core_loaded( bool $licensed )` – on `plugins_loaded` (priority 20)
- `wbw_re_notification_sent( array $args, array $result )`

## Filters

- `wbw_re_property_data( array $data, int $id )`
- `wbw_re_notification( array $args )` – change a notification before it is sent
- `wbw_re_send_sms( null, string $to, string $message, string $provider )` – return `true` or `WP_Error` to send with your own provider
- `wbw_re_integrations( array $all )` – add integrations
- `wbw_re_extensions( array $list )`
- `wbw_re_suite_catalogue( array $plugins )`
- `wbw_re_problems( array $problems, array $rows )`
- `wbw_re_accent_vars( array $css_variables )` – CSS variables that the brand colour sets
- `wbw_re_dedupe_files( array $file_names )` – library files that are loaded only once
- `wbw_re_skip_admin_tracking( bool $skip )`
- `wbw_re_sms_events( array $events )` – events that can text the owner (`hook`, `label`, `plugin`)

## Capability and role

Capability `manage_wbw_real_estate`: administrators always have it; the role `wbw_re_manager` (Real Estate Manager) has it together with the rights to manage properties, locations, media and comments.

## CSS variables

`--wbwre-primary`, `--wbwre-radius`, `--wbwre-font` on `:root`.

## Example: an SMS to the owner for each new inquiry

```php
add_action( 'wbwiq_created', function ( $inquiry_id ) {
	if ( function_exists( 'wbw_re_send_notification' ) ) {
		wbw_re_send_notification( array(
			'subject' => 'New inquiry #' . $inquiry_id,
			'message' => 'Open WordPress → Inquiries to reply.',
			'sms'     => 'admin',
			'event'   => 'inquiry',
		) );
	}
} );
```
