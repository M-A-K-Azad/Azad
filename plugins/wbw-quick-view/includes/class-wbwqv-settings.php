<?php
/**
 * WooCommerce → Quick View.
 *
 * @package WBWQuickView
 */

defined( 'ABSPATH' ) || exit;

class WBWQV_Settings {

	const PAGE  = 'wbwqv-settings';
	const GROUP = 'wbwqv_group';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwqv_reset', array( __CLASS__, 'reset' ) );
		add_action( 'admin_post_wbwqv_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_wbwqv_import', array( __CLASS__, 'import' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'cap' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWQV_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function cap() {
		return 'manage_woocommerce';
	}

	public static function url( $args = array() ) {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'WBW Quick View', 'wbw-quick-view' ), __( 'Quick View', 'wbw-quick-view' ), self::cap(), self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-quick-view' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( self::GROUP, WBWQV_Options::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWQV_Options', 'sanitize' ) ) );
	}

	private static function is_page() {
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public static function assets() {
		if ( ! self::is_page() ) {
			return;
		}
		wp_enqueue_style( 'wbwqv-admin', WBWQV_URL . 'assets/admin.css', array(), WBWQV_VERSION );
		wp_enqueue_style( 'wbwqv', WBWQV_URL . 'assets/quick-view.css', array(), WBWQV_VERSION );
		wp_add_inline_style( 'wbwqv', WBWQV_Options::css() );
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwqv-admin', WBWQV_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWQV_VERSION, true );
		wp_localize_script( 'wbwqv-admin', 'WBWQV_ADMIN', array( 'icons' => WBWQV_Buttons::icons(), 'choose' => __( 'Choose an icon', 'wbw-quick-view' ), 'use' => __( 'Use this picture', 'wbw-quick-view' ), 'reset' => __( 'Put all settings back to their original values? Your choices for single products and categories are kept.', 'wbw-quick-view' ) ) );
	}

	/* ------------------------------------------------------------ tools */

	public static function check( $action ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-quick-view' ), 403 );
		}
		check_admin_referer( $action );
	}

	public static function back( $note, $tab = 'advanced' ) {
		wp_safe_redirect( self::url( array( 'wbwqv_note' => $note ) ) . '#' . $tab );
		exit;
	}

	public static function reset() {
		self::check( 'wbwqv_reset' );
		delete_option( WBWQV_Options::OPTION );
		self::back( 'reset' );
	}

	public static function export() {
		self::check( 'wbwqv_export' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wbw-quick-view-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( array( 'plugin' => WBWQV_SLUG, 'version' => WBWQV_VERSION, 'options' => WBWQV_Options::all() ), JSON_PRETTY_PRINT );
		exit;
	}

	public static function import() {
		self::check( 'wbwqv_import' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce checked above; the path comes from PHP.
		$file = isset( $_FILES['file']['tmp_name'] ) && is_string( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && filesize( $_FILES['file']['tmp_name'] ) < MB_IN_BYTES ? $_FILES['file']['tmp_name'] : '';
		$data = $file ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || ! isset( $data['plugin'], $data['options'] ) || WBWQV_SLUG !== $data['plugin'] || ! is_array( $data['options'] ) ) {
			self::back( 'bad' );
		}
		update_option( WBWQV_Options::OPTION, WBWQV_Options::sanitize( $data['options'] + WBWQV_Options::all() ) );
		self::back( 'imported' );
	}

	/* ------------------------------------------------------------ page */

	private static function tabs() {
		return array(
			'general'  => __( 'General', 'wbw-quick-view' ),
			'button'   => __( 'Button', 'wbw-quick-view' ),
			'popup'    => __( 'Popup design', 'wbw-quick-view' ),
			'content'  => __( 'Product content', 'wbw-quick-view' ),
			'motion'   => __( 'Animation', 'wbw-quick-view' ),
			'mobile'   => __( 'Mobile', 'wbw-quick-view' ),
			'advanced' => __( 'Advanced', 'wbw-quick-view' ),
			'how-to'   => __( 'How to Use', 'wbw-quick-view' ),
		);
	}

	private static function field( $key, $f, $now ) {
		$name  = WBWQV_Options::OPTION . '[' . $key . ']';
		$id    = 'wbwqv_' . $key;
		$extra = isset( $f[4] ) ? $f[4] : array();
		$help  = isset( $extra['help'] ) ? '<p class="description" id="' . esc_attr( $id ) . '_h">' . esc_html( $extra['help'] ) . '</p>' : '';
		$data  = ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-key="' . esc_attr( $key ) . '"' . ( isset( $extra['var'] ) ? ' data-var="' . esc_attr( $extra['var'] ) . '" data-unit="' . esc_attr( isset( $extra['unit'] ) ? $extra['unit'] : '' ) . '"' : '' ) . ( $help ? ' aria-describedby="' . esc_attr( $id ) . '_h"' : '' );
		if ( 'check' === $f[1] ) {
			return '<tr><td colspan="2" class="wbwqv-ck"><label><input type="checkbox" value="1"' . $data . checked( $now, 1, false ) . '> ' . esc_html( $f[3] ) . '</label>' . $help . '</td></tr>';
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
			$html .= '<input type="text" class="wbwqv-color" value="' . esc_attr( $now ) . '" data-default-color="' . esc_attr( $f[2] ) . '"' . $data . '>';
		} elseif ( 'image' === $f[1] ) {
			$src   = $now ? wp_get_attachment_image_url( $now, 'thumbnail' ) : '';
			$html .= '<div class="wbwqv-pickimg"><input type="hidden" value="' . (int) $now . '"' . $data . '><img alt="" src="' . esc_url( (string) $src ) . '"' . ( $src ? '' : ' hidden' ) . '><button type="button" class="button wbwqv-pick">' . esc_html__( 'Choose picture', 'wbw-quick-view' ) . '</button> <button type="button" class="button-link wbwqv-unpick"' . ( $src ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'wbw-quick-view' ) . '</button></div>';
		} elseif ( 'text' === $f[1] ) {
			$html .= '<input type="text" class="regular-text" value="' . esc_attr( $now ) . '" placeholder="' . esc_attr( $extra['hint'] ) . '"' . $data . '>';
		} else {
			$html .= '<textarea class="large-text code" rows="6"' . ( current_user_can( 'manage_options' ) ? '' : ' readonly' ) . $data . '>' . esc_textarea( $now ) . '</textarea>';
		}
		return $html . $help . '</td></tr>';
	}

	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		$o     = WBWQV_Options::all();
		$note  = isset( $_GET['wbwqv_note'] ) ? sanitize_key( $_GET['wbwqv_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notes = array(
			'reset'    => array( 'success', __( 'All settings are back to their original values.', 'wbw-quick-view' ) ),
			'imported' => array( 'success', __( 'The settings were imported.', 'wbw-quick-view' ) ),
			'bad'      => array( 'error', __( 'This is not an export file of WBW Quick View. Nothing was changed.', 'wbw-quick-view' ) ),
		);
		?>
		<div class="wrap wbwqv-admin">
			<hr class="wp-header-end">
			<div class="wbwqv-hero">
				<div class="wbwqv-logo">WBW</div>
				<div class="wbwqv-hero-t">
					<h1><?php esc_html_e( 'WBW Quick View', 'wbw-quick-view' ); ?> <span class="wbwqv-ver">v<?php echo esc_html( WBWQV_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Shoppers look at a product and buy it without leaving the page.', 'wbw-quick-view' ); ?></p>
				</div>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="wbwqv-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-quick-view' ); ?></a>
				<?php endif; ?>
			</div>
			<?php settings_errors(); ?>
			<?php if ( isset( $notes[ $note ] ) && ! isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-<?php echo esc_attr( $notes[ $note ][0] ); ?> inline"><p><?php echo esc_html( $notes[ $note ][1] ); ?></p></div>
			<?php endif; ?>
			<nav class="wbwqv-navtabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-quick-view' ); ?>">
				<?php foreach ( self::tabs() as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="wbwqv-body">
				<div class="wbwqv-col">
					<form method="post" action="options.php" id="wbwqv-form">
						<?php
						settings_fields( self::GROUP );
						foreach ( self::tabs() as $tab => $label ) {
							if ( 'how-to' === $tab ) {
								continue;
							}
							echo '<section data-panel="' . esc_attr( $tab ) . '"><table class="form-table" role="presentation">';
							foreach ( WBWQV_Options::schema() as $key => $f ) {
								if ( $tab === $f[0] ) {
									echo self::field( $key, $f, $o[ $key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
								}
							}
							echo '</table></section>';
						}
						?>
						<div class="wbwqv-save"><?php submit_button( __( 'Save changes', 'wbw-quick-view' ), 'primary large', 'submit', false ); ?></div>
					</form>
					<section data-panel="advanced" class="wbwqv-tools">
						<h2><?php esc_html_e( 'Export and import', 'wbw-quick-view' ); ?></h2>
						<p><?php esc_html_e( 'All settings as one file, for example for another store.', 'wbw-quick-view' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwqv_export"><?php wp_nonce_field( 'wbwqv_export' ); ?><button class="button"><?php esc_html_e( 'Download export file', 'wbw-quick-view' ); ?></button></form>
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwqv_import"><?php wp_nonce_field( 'wbwqv_import' ); ?><input type="file" name="file" accept=".json,application/json" required aria-label="<?php esc_attr_e( 'Export file', 'wbw-quick-view' ); ?>"> <button class="button"><?php esc_html_e( 'Import', 'wbw-quick-view' ); ?></button></form>
						<h2><?php esc_html_e( 'Reset', 'wbw-quick-view' ); ?></h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwqv-reset"><input type="hidden" name="action" value="wbwqv_reset"><?php wp_nonce_field( 'wbwqv_reset' ); ?><button class="button"><?php esc_html_e( 'Reset all settings', 'wbw-quick-view' ); ?></button></form>
					</section>
					<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>
				<aside class="wbwqv-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-quick-view' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-quick-view' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Changes at once. Save to use it in your store.', 'wbw-quick-view' ); ?></p>
					<?php self::preview(); ?>
				</aside>
			</div>
		</div>
		<?php
	}

	/** The real button and the real popup with example content, so the preview looks like the store. */
	private static function preview() {
		$o   = WBWQV_Options::all();
		$pic = '<path d="M34 18 45 14q5 6 10 0l11 4 14 12-8 9-7-5v32H35V34l-7 5-8-9z"/>';
		$over = in_array( $o['place'], array( 'before', 'after', 'none' ), true ) ? 'bottom' : $o['place'];
		echo '<div data-show="button"><div class="wbwqv-demo"><div class="wbwqv-demo-pic"><svg viewBox="0 0 100 80" aria-hidden="true">' . $pic . '</svg>' . WBWQV_Buttons::button( null, $o['style'], 'wbwqv-over is-set wbwqv-p-' . $over ) . '</div><p><strong>' . esc_html__( 'Everyday T-shirt', 'wbw-quick-view' ) . '</strong><br>' . wp_kses_post( wc_price( 24 ) ) . '</p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().

		$part    = static function ( $key, $html ) use ( $o ) {
			return '<div data-part="' . esc_attr( $key ) . '"' . ( $o[ $key ] && 'none' !== $o[ $key ] ? '' : ' hidden' ) . '>' . $html . '</div>';
		};
		$content = '<div class="wbwqv-product product"><div class="wbwqv-g"><div class="wbwqv-gal" data-part="s_image"' . ( $o['s_image'] ? '' : ' hidden' ) . '><div class="wbwqv-stage"><svg class="wbwqv-img" viewBox="0 0 100 80">' . $pic . '</svg><div class="wbwqv-sale" data-part="s_sale"' . ( $o['s_sale'] ? '' : ' hidden' ) . '><span>' . esc_html__( 'Sale!', 'wbw-quick-view' ) . '</span></div></div></div><div class="wbwqv-info">'
			. $part( 's_title', '<h2 class="wbwqv-title">' . esc_html__( 'Everyday T-shirt', 'wbw-quick-view' ) . '</h2>' )
			. $part( 's_rating', '<div class="wbwqv-rating">★★★★☆ ' . esc_html__( '12 reviews', 'wbw-quick-view' ) . '</div>' )
			. $part( 's_price', '<p class="price wbwqv-price"><del>' . wc_price( 30 ) . '</del> <ins>' . wc_price( 24 ) . '</ins></p>' )
			. $part( 's_stock', '<p class="stock in-stock">' . esc_html__( 'In stock', 'wbw-quick-view' ) . '</p>' )
			. $part( 's_excerpt', '<div class="wbwqv-text"><p>' . esc_html__( 'Soft cotton, made to last. Fits true to size and keeps its shape after washing.', 'wbw-quick-view' ) . '</p></div>' )
			. $part( 's_cart', '<div class="wbwqv-cart"><form class="cart" onsubmit="return false"><div class="quantity wbwqv-q"><button type="button" class="wbwqv-s">−</button><input class="qty" value="1" readonly><button type="button" class="wbwqv-s">+</button></div><button type="button" class="single_add_to_cart_button">' . esc_html__( 'Add to cart', 'wbw-quick-view' ) . '</button></form></div>' )
			. $part( 's_link', '<p class="wbwqv-link"><a>' . esc_html( WBWQV_Options::text( 't_link' ) ) . ' →</a></p>' )
			. '</div></div>' . $part( 's_desc', '<div class="wbwqv-tabs"><div class="wbwqv-tablist"><button type="button" aria-selected="true">' . esc_html__( 'Description', 'wbw-quick-view' ) . '</button></div><div role="tabpanel">' . esc_html__( 'The description of the product.', 'wbw-quick-view' ) . '</div></div>' ) . '</div>';
		$shell   = str_replace( array( ' role="dialog" aria-modal="true"', ' tabindex="-1"' ), '', WBWQV_Popup::shell( $content ) );
		echo '<div data-show="popup" inert><div class="wbwqv-stagebox"><div class="wbwqv-stagein">' . $shell . '</div></div></div><p data-show="motion"><button type="button" class="button wbwqv-play">' . esc_html__( 'Play the animation', 'wbw-quick-view' ) . '</button></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Look at your shop', 'wbw-quick-view' ), __( 'Rest the mouse on a product: the button “Quick view” appears on its picture.', 'wbw-quick-view' ) ),
			array( __( 'Choose the look', 'wbw-quick-view' ), __( 'The Button and Popup design tabs set the place, colours, sizes and layout. The preview changes at once.', 'wbw-quick-view' ) ),
			array( __( 'Choose the content', 'wbw-quick-view' ), __( 'On the Product content tab, tick what shoppers see: pictures, price, variations, tabs and more products.', 'wbw-quick-view' ) ),
			array( __( 'Check it on a phone', 'wbw-quick-view' ), __( 'The Mobile tab has its own layout, sizes and gestures.', 'wbw-quick-view' ) ),
			array( __( 'Make exceptions', 'wbw-quick-view' ), __( 'Choose the pages on the General tab. Show or hide the button for a product category, or for one product in its Advanced tab.', 'wbw-quick-view' ) ),
			array( __( 'Renew your key', 'wbw-quick-view' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the buttons and the popup are off; all settings are kept.', 'wbw-quick-view' ) ),
		);
		echo '<ol class="wbwqv-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-quick-view' ) . '</h2>';
		foreach ( array(
			'[wbw_quick_view id="12"]' => __( 'The button for the product with this number. Without id it uses the product of the page or card.', 'wbw-quick-view' ),
			'[wbw_quick_view id="12" style="text" text="Look closer" icon="search"]' => __( 'With style="icon", "both" or "text", your own text, and icon="eye", "search", "expand", "plus" or "bag".', 'wbw-quick-view' ),
			'#wbwqv-12'                => __( 'As the address of any link, button or menu item: it opens product 12. Tick “Load the popup on all pages” on the Advanced tab first.', 'wbw-quick-view' ),
		) as $code => $text ) {
			echo '<p>' . esc_html( $text ) . '</p><pre>' . esc_html( $code ) . '</pre>';
		}
		echo '<p>' . esc_html__( 'In Elementor, use the widget WBW Quick View.', 'wbw-quick-view' ) . '</p><p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-quick-view-plugin/">' . esc_html__( 'Full tutorial', 'wbw-quick-view' ) . '</a></p>';
	}
}
