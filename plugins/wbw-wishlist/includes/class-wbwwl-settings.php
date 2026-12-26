<?php
/**
 * WooCommerce → Wishlist.
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

class WBWWL_Settings {

	const PAGE  = 'wbwwl-settings';
	const GROUP = 'wbwwl_group';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwwl_reset', array( __CLASS__, 'reset' ) );
		add_action( 'admin_post_wbwwl_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_wbwwl_import', array( __CLASS__, 'import' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'cap' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWWL_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function cap() {
		return 'manage_woocommerce';
	}

	public static function url( $args = array() ) {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'WBW Wishlist', 'wbw-wishlist' ), __( 'Wishlist', 'wbw-wishlist' ), self::cap(), self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-wishlist' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( self::GROUP, WBWWL_Options::PAGE, array( 'type' => 'integer', 'sanitize_callback' => 'absint' ) );
		register_setting( self::GROUP, WBWWL_Options::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWWL_Options', 'sanitize' ) ) );
	}

	private static function is_page() {
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public static function assets() {
		if ( ! self::is_page() ) {
			return;
		}
		wp_enqueue_style( 'wbwwl-admin', WBWWL_URL . 'assets/admin.css', array(), WBWWL_VERSION );
		wp_enqueue_style( 'wbwwl', WBWWL_URL . 'assets/wishlist.css', array(), WBWWL_VERSION );
		wp_add_inline_style( 'wbwwl', WBWWL_Options::css() );
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwwl-admin', WBWWL_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker', 'wc-enhanced-select' ), WBWWL_VERSION, true );
		wp_localize_script( 'wbwwl-admin', 'WBWWL_ADMIN', array( 'icons' => WBWWL_Buttons::icons(), 'reset' => __( 'Put all settings back to their original values? Wishlists are kept.', 'wbw-wishlist' ) ) );
	}

	/* ------------------------------------------------------------ tools */

	public static function check( $action ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-wishlist' ), 403 );
		}
		check_admin_referer( $action );
	}

	public static function back( $note, $tab = 'advanced' ) {
		wp_safe_redirect( self::url( array( 'wbwwl_note' => $note ) ) . '#' . $tab );
		exit;
	}

	public static function reset() {
		self::check( 'wbwwl_reset' );
		delete_option( WBWWL_Options::OPTION );
		self::back( 'reset' );
	}

	public static function export() {
		self::check( 'wbwwl_export' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wbw-wishlist-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( array( 'plugin' => WBWWL_SLUG, 'version' => WBWWL_VERSION, 'options' => WBWWL_Options::all() ), JSON_PRETTY_PRINT );
		exit;
	}

	public static function import() {
		self::check( 'wbwwl_import' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce checked above; the path comes from PHP.
		$file = isset( $_FILES['file']['tmp_name'] ) && is_string( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && filesize( $_FILES['file']['tmp_name'] ) < MB_IN_BYTES ? $_FILES['file']['tmp_name'] : '';
		$data = $file ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || ! isset( $data['plugin'], $data['options'] ) || WBWWL_SLUG !== $data['plugin'] || ! is_array( $data['options'] ) ) {
			self::back( 'bad' );
		}
		update_option( WBWWL_Options::OPTION, WBWWL_Options::sanitize( $data['options'] + WBWWL_Options::all() ) );
		self::back( 'imported' );
	}

	/* ------------------------------------------------------------ page */

	private static function tabs() {
		return array(
			'general'   => __( 'General', 'wbw-wishlist' ),
			'buttons'   => __( 'Buttons', 'wbw-wishlist' ),
			'page'      => __( 'Wishlist page', 'wbw-wishlist' ),
			'guests'    => __( 'Guests', 'wbw-wishlist' ),
			'sharing'   => __( 'Sharing', 'wbw-wishlist' ),
			'notify'    => __( 'Emails', 'wbw-wishlist' ),
			'analytics' => __( 'Statistics', 'wbw-wishlist' ),
			'advanced'  => __( 'Advanced', 'wbw-wishlist' ),
			'how-to'    => __( 'How to Use', 'wbw-wishlist' ),
		);
	}

	private static function field( $key, $f, $now ) {
		$name  = WBWWL_Options::OPTION . '[' . $key . ']';
		$id    = 'wbwwl_' . $key;
		$extra = isset( $f[4] ) ? $f[4] : array();
		$help  = isset( $extra['help'] ) ? '<p class="description" id="' . esc_attr( $id ) . '_h">' . esc_html( $extra['help'] ) . '</p>' : '';
		$data  = ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-key="' . esc_attr( $key ) . '"' . ( isset( $extra['var'] ) ? ' data-var="' . esc_attr( $extra['var'] ) . '" data-unit="' . esc_attr( isset( $extra['unit'] ) ? $extra['unit'] : '' ) . '"' : '' ) . ( $help ? ' aria-describedby="' . esc_attr( $id ) . '_h"' : '' );
		if ( 'check' === $f[1] ) {
			return '<tr><td colspan="2" class="wbwwl-ck"><label><input type="checkbox" value="1"' . $data . checked( $now, 1, false ) . '> ' . esc_html( $f[3] ) . '</label>' . $help . '</td></tr>';
		}
		$html = '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[3] ) . '</label></th><td>';
		if ( 'select' === $f[1] ) {
			$html .= '<select' . $data . '>';
			foreach ( $extra['choices'] as $v => $label ) {
				$html .= '<option value="' . esc_attr( $v ) . '" ' . selected( $now, $v, false ) . '>' . esc_html( $label ) . '</option>';
			}
			$html .= '</select>';
		} elseif ( 'number' === $f[1] ) {
			$html .= '<input type="number" class="small-text" min="' . (int) $extra['min'] . '" max="' . (int) $extra['max'] . '" value="' . (int) $now . '"' . $data . '>';
		} elseif ( 'color' === $f[1] ) {
			$html .= '<input type="text" class="wbwwl-color" value="' . esc_attr( $now ) . '" data-default-color="' . esc_attr( $f[2] ) . '"' . $data . '>';
		} elseif ( 'text' === $f[1] ) {
			$html .= '<input type="text" class="regular-text" value="' . esc_attr( $now ) . '" placeholder="' . esc_attr( $extra['hint'] ) . '"' . $data . '>';
		} else {
			$html .= '<textarea class="large-text code" rows="6"' . $data . '>' . esc_textarea( $now ) . '</textarea>';
		}
		return $html . $help . '</td></tr>';
	}

	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		$o     = WBWWL_Options::all();
		$note  = isset( $_GET['wbwwl_note'] ) ? sanitize_key( $_GET['wbwwl_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notes = array(
			'reset'    => array( 'success', __( 'All settings are back to their original values.', 'wbw-wishlist' ) ),
			'imported' => array( 'success', __( 'The settings were imported.', 'wbw-wishlist' ) ),
			'sent'       => array( 'success', __( 'The offer is on its way. Emails go out in small groups, so the last ones can take a while.', 'wbw-wishlist' ) ),
			'nobody'     => array( 'error', __( 'Nothing was sent: no customer who saved this product has agreed to offers.', 'wbw-wishlist' ) ),
			'draft'      => array( 'info', __( 'Nothing is sent yet. Check the offer below.', 'wbw-wishlist' ) ),
			'discarded'  => array( 'success', __( 'The offer was discarded.', 'wbw-wishlist' ) ),
			'incomplete' => array( 'error', __( 'Please choose a product and write a subject and a message.', 'wbw-wishlist' ) ),
			'coupon'     => array( 'error', __( 'There is no coupon with this code. Create it under Marketing → Coupons first.', 'wbw-wishlist' ) ),
			'bad'      => array( 'error', __( 'This is not an export file of WBW Wishlist. Nothing was changed.', 'wbw-wishlist' ) ),
		);
		?>
		<div class="wrap wbwwl-admin">
			<hr class="wp-header-end">
			<div class="wbwwl-hero">
				<div class="wbwwl-logo">WBW</div>
				<div class="wbwwl-hero-t">
					<h1><?php esc_html_e( 'WBW Wishlist', 'wbw-wishlist' ); ?> <span class="wbwwl-ver">v<?php echo esc_html( WBWWL_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Shoppers save what they like and buy it later.', 'wbw-wishlist' ); ?></p>
				</div>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="wbwwl-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-wishlist' ); ?></a>
				<?php endif; ?>
			</div>
			<?php settings_errors(); ?>
			<?php if ( isset( $notes[ $note ] ) && ! isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-<?php echo esc_attr( $notes[ $note ][0] ); ?> inline"><p><?php echo esc_html( $notes[ $note ][1] ); ?></p></div>
			<?php endif; ?>
			<nav class="wbwwl-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-wishlist' ); ?>">
				<?php foreach ( self::tabs() as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="wbwwl-body">
				<div class="wbwwl-col">
					<form method="post" action="options.php" id="wbwwl-form">
						<?php
						settings_fields( self::GROUP );
						foreach ( self::tabs() as $tab => $label ) {
							if ( 'how-to' === $tab ) {
								continue;
							}
							echo '<section data-panel="' . esc_attr( $tab ) . '"><table class="form-table" role="presentation">';
							foreach ( WBWWL_Options::schema() as $key => $f ) {
								if ( $tab === $f[0] ) {
									echo self::field( $key, $f, $o[ $key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
								}
							}
							if ( 'page' === $tab ) {
								echo '<tr><th scope="row"><label for="wbwwl_page">' . esc_html__( 'Page', 'wbw-wishlist' ) . '</label></th><td>';
								wp_dropdown_pages( array( 'name' => WBWWL_Options::PAGE, 'id' => 'wbwwl_page', 'selected' => WBWWL_Options::page_id(), 'show_option_none' => __( 'Choose a page', 'wbw-wishlist' ), 'option_none_value' => 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput
								echo '<p class="description">' . esc_html__( 'It needs the shortcode [wbw_wishlist] or the Elementor widget.', 'wbw-wishlist' ) . ' <a href="' . esc_url( WBWWL_Options::page_url() ) . '" target="_blank">' . esc_html__( 'Open the page', 'wbw-wishlist' ) . '</a></p></td></tr>';
							}
							echo '</table></section>';
						}
						?>
						<div class="wbwwl-save"><?php submit_button( __( 'Save changes', 'wbw-wishlist' ), 'primary large', 'submit', false ); ?></div>
					</form>
					<section data-panel="notify" class="wbwwl-tools"><?php WBWWL_Admin::offers(); ?></section>
					<section data-panel="analytics" class="wbwwl-tools"><?php WBWWL_Admin::analytics(); ?></section>
					<section data-panel="advanced" class="wbwwl-tools">
						<h2><?php esc_html_e( 'Export and import', 'wbw-wishlist' ); ?></h2>
						<p><?php esc_html_e( 'All settings as one file, for example for another store. Wishlists are not included.', 'wbw-wishlist' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwwl_export"><?php wp_nonce_field( 'wbwwl_export' ); ?><button class="button"><?php esc_html_e( 'Download export file', 'wbw-wishlist' ); ?></button></form>
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwwl_import"><?php wp_nonce_field( 'wbwwl_import' ); ?><input type="file" name="file" accept=".json,application/json" required aria-label="<?php esc_attr_e( 'Export file', 'wbw-wishlist' ); ?>"> <button class="button"><?php esc_html_e( 'Import', 'wbw-wishlist' ); ?></button></form>
						<h2><?php esc_html_e( 'Reset', 'wbw-wishlist' ); ?></h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwwl-reset"><input type="hidden" name="action" value="wbwwl_reset"><?php wp_nonce_field( 'wbwwl_reset' ); ?><button class="button"><?php esc_html_e( 'Reset all settings', 'wbw-wishlist' ); ?></button></form>
					</section>
					<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>
				<aside class="wbwwl-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-wishlist' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-wishlist' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Changes at once. Save to use it in your store.', 'wbw-wishlist' ); ?></p>
					<?php self::preview(); ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function preview() {
		$b = static function ( $style, $class ) {
			return WBWWL_Buttons::button( 0, $style, $class );
		};
		$o = WBWWL_Options::all();
		echo '<div class="wbwwl-demo"><div class="wbwwl-demo-pic"><svg viewBox="0 0 100 80" aria-hidden="true"><path d="M34 18 45 14q5 6 10 0l11 4 14 12-8 9-7-5v32H35V34l-7 5-8-9z"/></svg>' . $b( $o['loop_style'], 'wbwwl-loop wbwwl-p-' . ( 'left' === $o['loop_place'] ? 'left' : 'right' ) ) . '</div><p><strong>' . esc_html__( 'Everyday T-shirt', 'wbw-wishlist' ) . '</strong><br>' . wp_kses_post( wc_price( 24 ) ) . '</p>' . $b( $o['single_style'], 'wbwwl-single' ) . '</div><p class="description">' . esc_html__( 'Click a button to see the saved state.', 'wbw-wishlist' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Look at your shop', 'wbw-wishlist' ), __( 'Every product has a heart now, and the page “Wishlist” is ready.', 'wbw-wishlist' ) ),
			array( __( 'Choose the look', 'wbw-wishlist' ), __( 'On the Buttons tab, choose the place, icon, text and colours. The preview changes at once.', 'wbw-wishlist' ) ),
			array( __( 'Show the counter', 'wbw-wishlist' ), __( 'Add it to a menu on the General tab, or put [wbw_wishlist_count] in your header.', 'wbw-wishlist' ) ),
			array( __( 'Make exceptions', 'wbw-wishlist' ), __( 'Show or hide the button for a product category, or for one product in its Advanced tab.', 'wbw-wishlist' ) ),
			array( __( 'Win shoppers back', 'wbw-wishlist' ), __( 'Customers can ask for emails about price drops and stock. On the Emails tab you send offers to those who agreed.', 'wbw-wishlist' ) ),
			array( __( 'Renew your key', 'wbw-wishlist' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the buttons and the wishlist are hidden and no emails are sent; all wishlists are kept.', 'wbw-wishlist' ) ),
		);
		echo '<ol class="wbwwl-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcodes', 'wbw-wishlist' ) . '</h2>';
		foreach ( array(
			'[wbw_wishlist]'                       => __( 'The wishlist. With layout="grid", "table" or "compact" if you like.', 'wbw-wishlist' ),
			'[wbw_wishlist_button id="12"]'        => __( 'The button. Without id it uses the product of the page or card. With style="icon", "both" or "text".', 'wbw-wishlist' ),
			'[wbw_wishlist_count text="Wishlist"]' => __( 'The counter with a link to the wishlist.', 'wbw-wishlist' ),
			'[wbw_wishlist_directory]'             => __( 'Public wishlists with a search, if you allow them on the Sharing tab.', 'wbw-wishlist' ),
		) as $code => $text ) {
			echo '<p>' . esc_html( $text ) . '</p><pre>' . esc_html( $code ) . '</pre>';
		}
		echo '<p>' . esc_html__( 'In Elementor, use the widgets WBW Wishlist, WBW Wishlist Button and WBW Wishlist Counter.', 'wbw-wishlist' ) . '</p><p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-wishlist-plugin/">' . esc_html__( 'Full tutorial', 'wbw-wishlist' ) . '</a></p>';
	}
}
