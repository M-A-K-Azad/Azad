<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Vehicles, settings and the license key are kept unless the owner chose to delete them.
 * Pictures always stay in the Media Library.
 *
 * @package WBWVehicleSpecs
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-wbwvs-data.php';

delete_transient( WBWVS_Data::FACETS );
delete_option( 'wbwvs_rules' );
$wbwvs_options = get_option( WBWVS_Data::OPTION, array() );
if ( is_array( $wbwvs_options ) && ! empty( $wbwvs_options['delete_data'] ) ) {
	WBWVS_Data::register_types();
	do {
		$wbwvs_ids = get_posts(
			array(
				'post_type'   => WBWVS_Data::TYPE,
				'post_status' => array( 'any', 'trash', 'auto-draft' ),
				'numberposts' => 100,
				'fields'      => 'ids',
			)
		);
		$wbwvs_deleted = 0;
		foreach ( $wbwvs_ids as $wbwvs_id ) {
			$wbwvs_deleted += wp_delete_post( $wbwvs_id, true ) ? 1 : 0;
		}
	} while ( $wbwvs_deleted );
	$wbwvs_terms = get_terms(
		array(
			'taxonomy'   => WBWVS_Data::MAKE,
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	foreach ( is_array( $wbwvs_terms ) ? $wbwvs_terms : array() as $wbwvs_term ) {
		wp_delete_term( $wbwvs_term, WBWVS_Data::MAKE );
	}
	delete_option( WBWVS_Data::OPTION );
	delete_option( 'wbw_license_wbw-vehicle-specification-database' );
	flush_rewrite_rules();
}
