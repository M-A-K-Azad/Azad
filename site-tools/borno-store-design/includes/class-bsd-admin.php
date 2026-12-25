<?php
/** Appearance > Borno Design. @package Borno_Store_Design */

defined( 'ABSPATH' ) || exit;

class BSD_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_bsd_switch', array( __CLASS__, 'handle' ) );
	}

	public static function menu() {
		add_theme_page( 'Borno Design', 'Borno Design', 'manage_options', 'borno-design', array( __CLASS__, 'page' ) );
	}

	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You are not allowed to change the design.' );
		}
		check_admin_referer( 'bsd_switch' );
		if ( isset( $_POST['to'] ) && 'new' === $_POST['to'] ) {
			BSD_Switch::publish();
		} else {
			BSD_Switch::restore();
		}
		wp_safe_redirect( admin_url( 'themes.php?page=borno-design' ) );
		exit;
	}

	public static function page() {
		$live   = BSD_Switch::is_live();
		$labels = array(
			'home'   => 'Homepage',
			'header' => 'Header',
			'footer' => 'Footer and newsletter',
			'blog'   => 'Blog intro',
		);
		echo '<div class="wrap"><h1>Borno Design</h1><p>' . ( $live ? 'Visitors see the <strong>new design</strong>.' : 'Visitors see the <strong>old design</strong>.' ) . '</p>';
		echo '<h2>Edit in Elementor</h2><ul>';
		foreach ( $labels as $key => $label ) {
			$id = BSD_Layouts::id( $key );
			if ( $id ) {
				echo '<li><a class="button" href="' . esc_url( admin_url( 'post.php?post=' . $id . '&action=elementor' ) ) . '">' . esc_html( $label ) . '</a></li>';
			}
		}
		echo '</ul><h2>' . ( $live ? 'Restore the old design' : 'Publish the new design' ) . '</h2><p>' . ( $live ? 'The old homepage, header and footer come back. Your Elementor changes are kept.' : 'You can look first in a <a href="' . esc_url( add_query_arg( 'bsd_preview', get_option( BSD_Switch::PREVIEW ), home_url( '/' ) ) ) . '">private preview</a>.' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bsd_switch"><input type="hidden" name="to" value="' . ( $live ? 'old' : 'new' ) . '">';
		wp_nonce_field( 'bsd_switch' );
		submit_button( $live ? 'Restore the old design' : 'Publish the new design', $live ? 'secondary' : 'primary' );
		echo '</form></div>';
	}
}
