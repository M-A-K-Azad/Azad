<?php
// Runs when the plugin is deleted from the Plugins screen: removes its settings, the license and the extra gallery data of properties.
// Your images stay in the media library.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwpg_settings' );
delete_option( 'wbw_license_wbw-property-gallery' );
foreach ( array( '_wbwpg_videos', '_wbwpg_pairs', '_wbwpg_layout' ) as $k ) {
	delete_post_meta_by_key( $k );
}
