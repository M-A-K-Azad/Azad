<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * The own list of vehicles, the settings and the license key are kept unless the owner chose to delete them.
 * Vehicles of the WBW Vehicle Specification Database and pictures are never touched.
 *
 * @package WBWVehicleComparison
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-wbwvc-data.php';

delete_transient( WBWVC_Data::FACETS );
$wbwvc_options = get_option( WBWVC_Data::OPTION, array() );
if ( is_array( $wbwvc_options ) && ! empty( $wbwvc_options['delete_data'] ) ) {
	WBWVC_Data::register_type();
	do {
		$wbwvc_ids = get_posts(
			array(
				'post_type'   => WBWVC_Data::TYPE,
				'post_status' => array( 'any', 'trash', 'auto-draft' ),
				'numberposts' => 100,
				'fields'      => 'ids',
			)
		);
		$wbwvc_deleted = 0;
		foreach ( $wbwvc_ids as $wbwvc_id ) {
			$wbwvc_deleted += wp_delete_post( $wbwvc_id, true ) ? 1 : 0;
		}
	} while ( $wbwvc_deleted );
	delete_option( WBWVC_Data::OPTION );
	delete_option( 'wbw_license_wbw-vehicle-comparison-tool' );
}
