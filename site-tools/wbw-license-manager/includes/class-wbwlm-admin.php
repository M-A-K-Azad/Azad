<?php
/**
 * Admin screens: Products & durations, Keys, Settings.
 *
 * @package WBWLicenseManager
 */

defined( 'ABSPATH' ) || exit;

class WBWLM_Admin {

	const PAGE = 'wbw-license-manager';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_wbwlm_products', array( __CLASS__, 'save_products' ) );
		add_action( 'admin_post_wbwlm_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_post_wbwlm_key', array( __CLASS__, 'key_action' ) );
		add_action( 'admin_post_wbwlm_add_key', array( __CLASS__, 'add_key' ) );
		add_action( 'admin_notices', array( __CLASS__, 'legacy_notice' ) );
	}

	public static function menu() {
		add_menu_page( __( 'WBW License Manager', 'wbw-license-manager' ), __( 'WBW Keys', 'wbw-license-manager' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ), 'dashicons-admin-network', 58 );
	}

	private static function url( $tab = 'products', $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE, 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
	}

	private static function guard( $nonce ) {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( $nonce ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-license-manager' ) );
		}
	}

	public static function legacy_notice() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( $screen->id, self::PAGE ) ) {
			return;
		}
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active( 'wbw-license-server/wbw-license-server.php' ) ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'The old WBW License Server is still active. That is fine: keys it issued are moved here automatically the first time each website checks in (websites check twice a day). Keep it active for at least a few weeks so no older key is missed, and replace its form shortcode on the Get License Key page with [wbw_license_form].', 'wbw-license-manager' ) . '</p></div>';
		}
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'products'; // phpcs:ignore WordPress.Security.NonceVerification
		$tabs = array(
			'products' => __( 'Products & key duration', 'wbw-license-manager' ),
			'keys'     => __( 'Keys', 'wbw-license-manager' ),
			'settings' => __( 'Defaults & emails', 'wbw-license-manager' ),
		);
		echo '<div class="wrap"><h1>' . esc_html__( 'WBW License Manager', 'wbw-license-manager' ) . '</h1>';
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Saved.', 'wbw-license-manager' ) . '</p></div>';
		}
		if ( isset( $_GET['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-error"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['error'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
		}
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $k => $label ) {
			echo '<a class="nav-tab' . ( $k === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( self::url( $k ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><div style="margin-top:1rem">';
		if ( 'keys' === $tab ) {
			self::tab_keys();
		} elseif ( 'settings' === $tab ) {
			self::tab_settings();
		} else {
			self::tab_products();
		}
		echo '</div></div>';
	}

	private static function tab_products() {
		$s        = WBWLM_Store::settings();
		$products = WBWLM_Store::products();
		$types    = WBWLM_Store::types();
		echo '<p>' . esc_html( sprintf( /* translators: 1: days, 2: days */ __( 'Every product in this list can be chosen on the Get License Key form. Leave "Key valid for" empty to use the default (%1$d days) and "Grace" empty to use the default (%2$d days). A new duration applies to keys issued or renewed from now on. Set a product to Off to hide it from the form; existing keys keep working until they expire.', 'wbw-license-manager' ), (int) $s['duration'], (int) $s['grace'] ) ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'wbwlm_products' );
		echo '<input type="hidden" name="action" value="wbwlm_products">';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Name', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Slug', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Type', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Category', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Key valid for (days)', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Grace after expiry (days)', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Tutorial URL', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'On form', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Keys', 'wbw-license-manager' ) . '</th></tr></thead><tbody>';
		$counts = self::counts_by_product();
		$i      = 0;
		foreach ( $products as $slug => $p ) {
			self::product_row( $i++, $slug, $p, $types, isset( $counts[ $slug ] ) ? $counts[ $slug ] : 0, false );
		}
		for ( $n = 0; $n < 3; $n++ ) {
			self::product_row( $i++, '', array( 'name' => '', 'type' => 'plugin', 'duration' => 0, 'grace' => -1, 'tutorial' => '', 'enabled' => 1, 'category' => '' ), $types, 0, true );
		}
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'Add a new product in an empty row: its slug must be the one the plugin or theme sends (for example wbw-my-plugin). To change a slug, add a new row – keys belong to their slug.', 'wbw-license-manager' ) . '</p>';
		submit_button( __( 'Save products', 'wbw-license-manager' ) );
		echo '</form>';
	}

	private static function product_row( $i, $slug, $p, $types, $count, $new ) {
		$n = 'p[' . $i . ']';
		echo '<tr>';
		echo '<td><input type="text" name="' . esc_attr( $n ) . '[name]" value="' . esc_attr( $p['name'] ) . '" class="regular-text" style="width:100%;min-width:230px" placeholder="' . ( $new ? esc_attr__( 'New product name', 'wbw-license-manager' ) : '' ) . '"></td>';
		if ( $new ) {
			echo '<td><input type="text" name="' . esc_attr( $n ) . '[slug]" value="" placeholder="wbw-…" style="width:100%"></td>';
		} else {
			echo '<td><code>' . esc_html( $slug ) . '</code><input type="hidden" name="' . esc_attr( $n ) . '[slug]" value="' . esc_attr( $slug ) . '"></td>';
		}
		echo '<td><select name="' . esc_attr( $n ) . '[type]">';
		foreach ( $types as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $p['type'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td>';
		$cat = isset( $p['category'] ) ? $p['category'] : '';
		echo '<td><select name="' . esc_attr( $n ) . '[category]"><option value="">' . esc_html__( 'None', 'wbw-license-manager' ) . '</option>';
		foreach ( WBWLM_Store::categories() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cat, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td>';
		echo '<td><input type="number" min="1 max="3650" name="' . esc_attr( $n ) . '[duration]" value="' . ( (int) $p['duration'] > 0 ? (int) $p['duration'] : '' ) . '" placeholder="' . esc_attr__( 'default', 'wbw-license-manager' ) . '" style="width:7em"></td>';
		echo '<td><input type="number" min="0" max="365" name="' . esc_attr( $n ) . '[grace]" value="' . ( (int) $p['grace'] >= 0 ? (int) $p['grace'] : '' ) . '" placeholder="' . esc_attr__( 'default', 'wbw-license-manager' ) . '" style="width:7em"></td>';
		echo '<td><input type="url" name="' . esc_attr( $n ) . '[tutorial]" value="' . esc_attr( $p['tutorial'] ) . '" style="width:100%"></td>';
		echo '<td><input type="checkbox" name="' . esc_attr( $n ) . '[enabled]" value="1"' . checked( ! empty( $p['enabled'] ), true, false ) . '></td>';
		echo '<td>' . ( $new ? '' : '<a href="' . esc_url( self::url( 'keys', array( 'product' => $slug ) ) ) . '">' . (int) $count . '</a>' ) . '</td>';
		echo '</tr>';
	}

	private static function counts_by_product() {
		global $wpdb;
		$out = array();
		foreach ( (array) $wpdb->get_results( 'SELECT product, COUNT(*) c FROM ' . WBWLM_Store::table() . ' GROUP BY product', ARRAY_A ) as $r ) { // phpcs:ignore
			$out[ $r['product'] ] = (int) $r['c'];
		}
		return $out;
	}

	public static function save_products() {
		self::guard( 'wbwlm_products' );
		$in  = isset( $_POST['p'] ) && is_array( $_POST['p'] ) ? wp_unslash( $_POST['p'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$old = WBWLM_Store::products();
		$out = array();
		foreach ( $in as $row ) {
			$slug = isset( $row['slug'] ) ? sanitize_key( $row['slug'] ) : '';
			$name = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
			if ( ! $slug || ! $name ) {
				if ( $slug && isset( $old[ $slug ] ) ) {
					$out[ $slug ] = $old[ $slug ]; // Never lose an existing product by clearing its name.
				}
				continue;
			}
			$type         = isset( $row['type'] ) && array_key_exists( $row['type'], WBWLM_Store::types() ) ? $row['type'] : 'plugin';
			$out[ $slug ] = array(
				'name'     => $name,
				'type'     => $type,
				'duration' => isset( $row['duration'] ) && '' !== $row['duration'] ? min( 3650, max( 1, (int) $row['duration'] ) ) : 0,
				'grace'    => isset( $row['grace'] ) && '' !== $row['grace'] ? min( 365, max( 0, (int) $row['grace'] ) ) : -1,
				'tutorial' => isset( $row['tutorial'] ) ? esc_url_raw( $row['tutorial'] ) : '',
				'enabled'  => empty( $row['enabled'] ) ? 0 : 1,
				'category' => isset( $row['category'] ) && array_key_exists( $row['category'], WBWLM_Store::categories() ) ? $row['category'] : '',
			);
		}
		update_option( WBWLM_Store::PRODUCTS, $out, false );
		wp_safe_redirect( self::url( 'products', array( 'saved' => 1 ) ) );
		exit;
	}

	private static function tab_settings() {
		$s = WBWLM_Store::settings();
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'wbwlm_settings' );
		echo '<input type="hidden" name="action" value="wbwlm_settings"><table class="form-table" role="presentation">';
		$rows = array(
			array( 'duration', __( 'Default key duration (days)', 'wbw-license-manager' ), 'number', __( '30 = one month. Used by every product that has no duration of its own. When you start selling a product, give it its own duration on the Products tab.', 'wbw-license-manager' ) ),
			array( 'grace', __( 'Default grace after expiry (days)', 'wbw-license-manager' ), 'number', __( '0 = the product is disabled as soon as its key expires.', 'wbw-license-manager' ) ),
			array( 'reminder_days', __( 'Reminder before expiry (days)', 'wbw-license-manager' ), 'number', __( 'Customers see a dashboard notice from 5 days before expiry (built into every product); the reminder email goes out this many days before.', 'wbw-license-manager' ) ),
			array( 'from_name', __( 'Email sender name', 'wbw-license-manager' ), 'text', '' ),
			array( 'rate_limit', __( 'Keys per visitor per hour', 'wbw-license-manager' ), 'number', __( 'Protects the form from abuse.', 'wbw-license-manager' ) ),
		);
		foreach ( $rows as $r ) {
			echo '<tr><th><label for="wbwlm-' . esc_attr( $r[0] ) . '">' . esc_html( $r[1] ) . '</label></th><td><input id="wbwlm-' . esc_attr( $r[0] ) . '" type="' . esc_attr( $r[2] ) . '" name="s[' . esc_attr( $r[0] ) . ']" value="' . esc_attr( $s[ $r[0] ] ) . '" class="' . ( 'text' === $r[2] ? 'regular-text' : 'small-text' ) . '" min="0">';
			if ( $r[3] ) {
				echo '<p class="description">' . esc_html( $r[3] ) . '</p>';
			}
			echo '</td></tr>';
		}
		echo '<tr><th>' . esc_html__( 'Emails', 'wbw-license-manager' ) . '</th><td><label><input type="checkbox" name="s[emails]" value="1"' . checked( ! empty( $s['emails'] ), true, false ) . '> ' . esc_html__( 'Send the key, the reminder before expiry and the "disabled" notice by email', 'wbw-license-manager' ) . '</label></td></tr>';
		echo '</table>';
		submit_button();
		echo '</form>';
		echo '<h2>' . esc_html__( 'Form shortcode', 'wbw-license-manager' ) . '</h2><p><code>[wbw_license_form]</code> — ' . esc_html__( 'the key form with the searchable theme / template / plugin picker. Link to a product with ?product=slug.', 'wbw-license-manager' ) . '</p>';
	}

	public static function save_settings() {
		self::guard( 'wbwlm_settings' );
		$in = isset( $_POST['s'] ) && is_array( $_POST['s'] ) ? wp_unslash( $_POST['s'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$d  = WBWLM_Store::default_settings();
		update_option(
			WBWLM_Store::SETTINGS,
			array(
				'duration'      => isset( $in['duration'] ) ? min( 3650, max( 1, (int) $in['duration'] ) ) : $d['duration'],
				'grace'         => isset( $in['grace'] ) ? min( 365, max( 0, (int) $in['grace'] ) ) : $d['grace'],
				'reminder_days' => isset( $in['reminder_days'] ) ? min( 60, max( 1, (int) $in['reminder_days'] ) ) : $d['reminder_days'],
				'emails'        => empty( $in['emails'] ) ? 0 : 1,
				'from_name'     => isset( $in['from_name'] ) ? sanitize_text_field( $in['from_name'] ) : $d['from_name'],
				'rate_limit'    => isset( $in['rate_limit'] ) ? min( 1000, max( 1, (int) $in['rate_limit'] ) ) : $d['rate_limit'],
			),
			false
		);
		wp_safe_redirect( self::url( 'settings', array( 'saved' => 1 ) ) );
		exit;
	}

	/* ------------------------------------------------------------ keys */

	private static function tab_keys() {
		global $wpdb;
		$table   = WBWLM_Store::table();
		$product = isset( $_GET['product'] ) ? sanitize_key( wp_unslash( $_GET['product'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$q       = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$paged   = max( 1, isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 ); // phpcs:ignore WordPress.Security.NonceVerification
		$per     = 50;
		$where   = '1=1';
		$args    = array();
		if ( $product ) {
			$where .= ' AND product = %s';
			$args[] = $product;
		}
		if ( $q ) {
			$like   = '%' . $wpdb->esc_like( $q ) . '%';
			$where .= ' AND ( license_key LIKE %s OR site LIKE %s OR email LIKE %s )';
			array_push( $args, $like, $like, $like );
		}
		$total = (int) $wpdb->get_var( $args ? $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$where}", $args ) : "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$where} ORDER BY expires_at DESC LIMIT %d OFFSET %d", array_merge( $args, array( $per, ( $paged - 1 ) * $per ) ) ), ARRAY_A ); // phpcs:ignore

		$products = WBWLM_Store::products();
		echo '<form method="get" style="display:flex;gap:.5rem;align-items:center;margin-bottom:1rem"><input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '"><input type="hidden" name="tab" value="keys">';
		echo '<select name="product"><option value="">' . esc_html__( 'All products', 'wbw-license-manager' ) . '</option>';
		foreach ( $products as $slug => $p ) {
			echo '<option value="' . esc_attr( $slug ) . '"' . selected( $product, $slug, false ) . '>' . esc_html( $p['name'] ) . '</option>';
		}
		echo '</select><input type="search" name="s" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr__( 'Key, website or email', 'wbw-license-manager' ) . '">';
		submit_button( __( 'Filter', 'wbw-license-manager' ), 'secondary', '', false );
		/* translators: %d: number of keys */
		echo ' <span>' . esc_html( sprintf( _n( '%d key', '%d keys', $total, 'wbw-license-manager' ), $total ) ) . '</span></form>';

		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Key', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Product', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Website', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Email', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Expires (UTC)', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'State', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Last check', 'wbw-license-manager' ) . '</th><th>' . esc_html__( 'Actions', 'wbw-license-manager' ) . '</th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="8">' . esc_html__( 'No keys yet.', 'wbw-license-manager' ) . '</td></tr>';
		}
		$colors = array(
			'active'   => '#008a20',
			'expiring' => '#996800',
			'grace'    => '#b32d2e',
			'expired'  => '#b32d2e',
			'revoked'  => '#50575e',
		);
		foreach ( $rows as $r ) {
			$state = WBWLM_Store::state( $r );
			$act   = function ( $do, $label, $extra = array() ) use ( $r ) {
				$url = wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'wbwlm_key', 'do' => $do, 'id' => (int) $r['id'] ), $extra ), admin_url( 'admin-post.php' ) ), 'wbwlm_key_' . (int) $r['id'] );
				$js  = 'delete' === $do ? ' onclick="return confirm(\'' . esc_js( __( 'Delete this key? The website will lose its license.', 'wbw-license-manager' ) ) . '\')"' : '';
				return '<a href="' . esc_url( $url ) . '"' . $js . '>' . esc_html( $label ) . '</a>';
			};
			$name = isset( $products[ $r['product'] ] ) ? $products[ $r['product'] ]['name'] : $r['product'];
			echo '<tr><td><code>' . esc_html( $r['license_key'] ) . '</code>' . ( 'migrated' === $r['source'] ? ' <small>(' . esc_html__( 'moved from old server', 'wbw-license-manager' ) . ')</small>' : '' ) . '</td>';
			echo '<td>' . esc_html( $name ) . '</td><td>' . esc_html( $r['site'] ) . '</td><td>' . esc_html( $r['email'] ) . '</td><td>' . esc_html( $r['expires_at'] ) . '</td>';
			echo '<td><strong style="color:' . esc_attr( $colors[ $state ] ) . '">' . esc_html( ucfirst( $state ) ) . '</strong></td><td>' . esc_html( $r['last_check'] ? human_time_diff( strtotime( $r['last_check'] . ' UTC' ) ) . ' ' . __( 'ago', 'wbw-license-manager' ) : '—' ) . '</td><td>';
			$links = array(
				$act( 'extend', '+' . WBWLM_Store::duration( $r['product'] ) . ' ' . __( 'days', 'wbw-license-manager' ) ),
				$act( 'expire', __( 'Expire now', 'wbw-license-manager' ) ),
				'revoked' === $r['status'] ? $act( 'restore', __( 'Restore', 'wbw-license-manager' ) ) : $act( 'revoke', __( 'Revoke', 'wbw-license-manager' ) ),
				$act( 'delete', __( 'Delete', 'wbw-license-manager' ) ),
			);
			echo implode( ' · ', $links ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table>';
		$pages = (int) ceil( $total / $per );
		if ( $pages > 1 ) {
			echo '<p>';
			for ( $p = 1; $p <= $pages; $p++ ) {
				echo $p === $paged ? '<strong>' . (int) $p . '</strong> ' : '<a href="' . esc_url( self::url( 'keys', array( 'product' => $product, 's' => $q, 'paged' => $p ) ) ) . '">' . (int) $p . '</a> ';
			}
			echo '</p>';
		}

		echo '<h2>' . esc_html__( 'Issue a key manually', 'wbw-license-manager' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">';
		wp_nonce_field( 'wbwlm_add_key' );
		echo '<input type="hidden" name="action" value="wbwlm_add_key"><select name="product" required>';
		foreach ( $products as $slug => $p ) {
			echo '<option value="' . esc_attr( $slug ) . '">' . esc_html( $p['name'] ) . '</option>';
		}
		echo '</select><input type="url" name="site_url" placeholder="https://example.com" required><input type="email" name="email" placeholder="email@example.com" required><label><input type="checkbox" name="send" value="1" checked> ' . esc_html__( 'Email the key', 'wbw-license-manager' ) . '</label>';
		submit_button( __( 'Issue or renew', 'wbw-license-manager' ), 'secondary', '', false );
		echo '</form>';
	}

	public static function key_action() {
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		self::guard( 'wbwlm_key_' . $id );
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBWLM_Store::table() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore
		$do  = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		if ( $row ) {
			switch ( $do ) {
				case 'extend':
					$base = max( time(), strtotime( $row['expires_at'] . ' UTC' ) );
					WBWLM_Store::update( $id, array( 'expires_at' => gmdate( 'Y-m-d H:i:s', $base + WBWLM_Store::duration( $row['product'] ) * DAY_IN_SECONDS ) ) );
					break;
				case 'expire':
					WBWLM_Store::update( $id, array( 'expires_at' => gmdate( 'Y-m-d H:i:s', time() - 60 ) ) );
					break;
				case 'revoke':
					WBWLM_Store::update( $id, array( 'status' => 'revoked' ) );
					break;
				case 'restore':
					WBWLM_Store::update( $id, array( 'status' => 'active' ) );
					break;
				case 'delete':
					WBWLM_Store::delete( $id );
					break;
			}
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : self::url( 'keys' ) );
		exit;
	}

	public static function add_key() {
		self::guard( 'wbwlm_add_key' );
		$product = isset( $_POST['product'] ) ? sanitize_key( wp_unslash( $_POST['product'] ) ) : '';
		$site    = isset( $_POST['site_url'] ) ? esc_url_raw( wp_unslash( $_POST['site_url'] ) ) : '';
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! WBWLM_Store::product( $product ) || ! wp_parse_url( $site, PHP_URL_HOST ) || ! is_email( $email ) ) {
			wp_safe_redirect( self::url( 'keys', array( 'error' => rawurlencode( __( 'Please choose a product and enter a valid website and email.', 'wbw-license-manager' ) ) ) ) );
			exit;
		}
		$existing = WBWLM_Store::get_by_site( $product, WBWLM_Store::normalize_site( $site ) );
		$row      = WBWLM_Store::issue( $product, $site, $email, 1, $existing ? $existing['license_key'] : '' );
		if ( is_wp_error( $row ) ) {
			wp_safe_redirect( self::url( 'keys', array( 'error' => rawurlencode( $row->get_error_message() ) ) ) );
			exit;
		}
		if ( ! empty( $_POST['send'] ) ) {
			WBWLM_Mailer::send_key( $row );
		}
		wp_safe_redirect( self::url( 'keys', array( 's' => $row['license_key'] ) ) );
		exit;
	}
}
