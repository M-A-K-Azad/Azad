<?php
// Runs when the plugin is deleted from the Plugins screen. Agent and agency posts are kept
// (they are your content); settings, the license and property → agent links are removed.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwag_settings' );
delete_option( 'wbwag_rewrite' );
delete_option( 'wbw_license_wbw-agent-manager' );
delete_metadata( 'post', 0, '_wbw_agent_id', '', true );
