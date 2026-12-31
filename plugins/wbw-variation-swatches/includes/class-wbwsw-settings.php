<?php
/**
 * WooCommerce → Variation Swatches.
 *
 * @package WBWVariationSwatches
 */

defined( 'ABSPATH' ) || exit;

class WBWSW_Settings {

	const PAGE  = 'wbwsw-settings';
	const GROUP = 'wbwsw_group';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwsw_reset', array( __CLASS__, 'reset' ) );
		add_action( 'admin_post_wbwsw_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_wbwsw_import', array( __CLASS__, 'import' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'cap' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWSW_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function cap() {
		return 'manage_woocommerce';
	}

	public static function url( $args = array() ) {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'WBW Variation Swatches', 'wbw-variation-swatches' ), __( 'Variation Swatches', 'wbw-variation-swatches' ), self::cap(), self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-variation-swatches' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( self::GROUP, WBWSW_Options::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWSW_Options', 'sanitize' ) ) );
	}

	private static function is_page() {
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public static function assets() {
		if ( ! self::is_page() ) {
			return;
		}
		WBWSW_Admin::enqueue();
		wp_enqueue_style( 'wbwsw', WBWSW_URL . 'assets/swatches.css', array(), WBWSW_VERSION );
		wp_add_inline_style( 'wbwsw', WBWSW_Options::css() );
	}

	/* ------------------------------------------------------------ tools */

	private static function check( $action ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-variation-swatches' ), 403 );
		}
		check_admin_referer( $action );
	}

	private static function back( $note ) {
		wp_safe_redirect( self::url( array( 'wbwsw_note' => $note ) ) . '#advanced' );
		exit;
	}

	public static function reset() {
		self::check( 'wbwsw_reset' );
		delete_option( WBWSW_Options::OPTION );
		self::back( 'reset' );
	}

	/** Settings, attribute types and term colours. Pictures belong to one website and stay there. */
	public static function export() {
		self::check( 'wbwsw_export' );
		$terms = array();
		foreach ( wc_get_attribute_taxonomy_names() as $tax ) {
			$list = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'meta_key' => 'wbwsw_color' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			foreach ( is_array( $list ) ? $list : array() as $t ) {
				$terms[] = array( 'taxonomy' => $tax, 'slug' => $t->slug, 'color' => get_term_meta( $t->term_id, 'wbwsw_color', true ), 'color2' => get_term_meta( $t->term_id, 'wbwsw_color2', true ) );
			}
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wbw-variation-swatches-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( array( 'plugin' => WBWSW_SLUG, 'version' => WBWSW_VERSION, 'options' => WBWSW_Options::all(), 'types' => (object) get_option( WBWSW_Options::TYPES, array() ), 'terms' => $terms ), JSON_PRETTY_PRINT );
		exit;
	}

	public static function import() {
		self::check( 'wbwsw_import' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce checked above; the path comes from PHP.
		$file = isset( $_FILES['file']['tmp_name'] ) && is_string( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && filesize( $_FILES['file']['tmp_name'] ) < MB_IN_BYTES ? $_FILES['file']['tmp_name'] : '';
		$data = $file ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || ! isset( $data['plugin'], $data['options'] ) || WBWSW_SLUG !== $data['plugin'] || ! is_array( $data['options'] ) ) {
			self::back( 'bad' );
		}
		update_option( WBWSW_Options::OPTION, WBWSW_Options::sanitize( $data['options'] + WBWSW_Options::all() ) );
		foreach ( isset( $data['types'] ) && is_array( $data['types'] ) ? $data['types'] : array() as $name => $type ) {
			WBWSW_Options::save_attribute_type( wc_sanitize_taxonomy_name( $name ), $type );
		}
		foreach ( isset( $data['terms'] ) && is_array( $data['terms'] ) ? $data['terms'] : array() as $t ) {
			if ( ! is_array( $t ) || ! isset( $t['taxonomy'], $t['slug'], $t['color'] ) || ! is_string( $t['taxonomy'] ) || ! is_string( $t['slug'] ) || ! is_string( $t['color'] ) || ! in_array( $t['taxonomy'], wc_get_attribute_taxonomy_names(), true ) ) {
				continue;
			}
			$term = get_term_by( 'slug', $t['slug'], $t['taxonomy'] );
			$c    = sanitize_hex_color( $t['color'] );
			if ( $term && $c ) {
				$c2 = isset( $t['color2'] ) && is_string( $t['color2'] ) ? sanitize_hex_color( $t['color2'] ) : '';
				update_term_meta( $term->term_id, 'wbwsw_color', $c );
				if ( $c2 ) {
					update_term_meta( $term->term_id, 'wbwsw_color2', $c2 );
				} else {
					delete_term_meta( $term->term_id, 'wbwsw_color2' );
				}
			}
		}
		self::back( 'imported' );
	}

	/* ------------------------------------------------------------ page */

	private static function tabs() {
		return array(
			'general'  => __( 'General', 'wbw-variation-swatches' ),
			'display'  => __( 'Display', 'wbw-variation-swatches' ),
			'style'    => __( 'Style', 'wbw-variation-swatches' ),
			'tooltip'  => __( 'Tooltip', 'wbw-variation-swatches' ),
			'archive'  => __( 'Shop lists', 'wbw-variation-swatches' ),
			'advanced' => __( 'Advanced', 'wbw-variation-swatches' ),
			'how-to'   => __( 'How to Use', 'wbw-variation-swatches' ),
		);
	}

	private static function field( $key, $f, $now ) {
		$name  = WBWSW_Options::OPTION . '[' . $key . ']';
		$id    = 'wbwsw_' . $key;
		$extra = isset( $f[4] ) ? $f[4] : array();
		$help  = isset( $extra['help'] ) ? '<p class="description" id="' . esc_attr( $id ) . '_h">' . esc_html( $extra['help'] ) . '</p>' : '';
		$data  = ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-key="' . esc_attr( $key ) . '"' . ( isset( $extra['var'] ) ? ' data-var="' . esc_attr( $extra['var'] ) . '" data-unit="' . esc_attr( isset( $extra['unit'] ) ? $extra['unit'] : '' ) . '"' : '' ) . ( $help ? ' aria-describedby="' . esc_attr( $id ) . '_h"' : '' );
		if ( 'check' === $f[1] ) {
			return '<tr><td colspan="2" class="wbwsw-ck"><label><input type="checkbox" value="1"' . $data . checked( $now, 1, false ) . '> ' . esc_html( $f[3] ) . '</label>' . $help . '</td></tr>';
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
			$html .= '<input type="text" class="wbwsw-color" value="' . esc_attr( $now ) . '" data-default-color="' . esc_attr( $f[2] ) . '"' . $data . '>';
		} else {
			$html .= '<textarea class="large-text code" rows="6"' . $data . '>' . esc_textarea( $now ) . '</textarea>';
		}
		return $html . $help . '</td></tr>';
	}

	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		$o     = WBWSW_Options::all();
		$note  = isset( $_GET['wbwsw_note'] ) ? sanitize_key( $_GET['wbwsw_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notes = array(
			'reset'    => array( 'success', __( 'All settings are back to their original values.', 'wbw-variation-swatches' ) ),
			'imported' => array( 'success', __( 'The settings were imported.', 'wbw-variation-swatches' ) ),
			'bad'      => array( 'error', __( 'This is not an export file of WBW Variation Swatches. Nothing was changed.', 'wbw-variation-swatches' ) ),
		);
		?>
		<div class="wrap wbwsw-admin">
			<hr class="wp-header-end">
			<div class="wbwsw-hero">
				<div class="wbwsw-logo">WBW</div>
				<div class="wbwsw-hero-t">
					<h1><?php esc_html_e( 'WBW Variation Swatches', 'wbw-variation-swatches' ); ?> <span class="wbwsw-ver">v<?php echo esc_html( WBWSW_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Colours, images and labels in place of dropdowns.', 'wbw-variation-swatches' ); ?></p>
				</div>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="wbwsw-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-variation-swatches' ); ?></a>
				<?php endif; ?>
			</div>
			<?php settings_errors(); ?>
			<?php if ( isset( $notes[ $note ] ) && ! isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-<?php echo esc_attr( $notes[ $note ][0] ); ?> inline"><p><?php echo esc_html( $notes[ $note ][1] ); ?></p></div>
			<?php endif; ?>
			<nav class="wbwsw-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-variation-swatches' ); ?>">
				<?php foreach ( self::tabs() as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="wbwsw-body">
				<div class="wbwsw-col">
					<form method="post" action="options.php" id="wbwsw-form">
						<?php
						settings_fields( self::GROUP );
						foreach ( self::tabs() as $tab => $label ) {
							if ( 'how-to' === $tab ) {
								continue;
							}
							echo '<section data-panel="' . esc_attr( $tab ) . '"><table class="form-table" role="presentation">';
							foreach ( WBWSW_Options::schema() as $key => $f ) {
								if ( $tab === $f[0] ) {
									echo self::field( $key, $f, $o[ $key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
								}
							}
							echo '</table></section>';
						}
						?>
						<div class="wbwsw-save"><?php submit_button( __( 'Save changes', 'wbw-variation-swatches' ), 'primary large', 'submit', false ); ?></div>
					</form>
					<section data-panel="advanced" class="wbwsw-tools">
						<h2><?php esc_html_e( 'Export and import', 'wbw-variation-swatches' ); ?></h2>
						<p><?php esc_html_e( 'Settings, swatch types and term colours as one file. Pictures are not included.', 'wbw-variation-swatches' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwsw_export"><?php wp_nonce_field( 'wbwsw_export' ); ?><button class="button"><?php esc_html_e( 'Download export file', 'wbw-variation-swatches' ); ?></button></form>
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwsw_import"><?php wp_nonce_field( 'wbwsw_import' ); ?><input type="file" name="file" accept=".json,application/json" required aria-label="<?php esc_attr_e( 'Export file', 'wbw-variation-swatches' ); ?>"> <button class="button"><?php esc_html_e( 'Import', 'wbw-variation-swatches' ); ?></button></form>
						<h2><?php esc_html_e( 'Reset', 'wbw-variation-swatches' ); ?></h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwsw-reset"><input type="hidden" name="action" value="wbwsw_reset"><?php wp_nonce_field( 'wbwsw_reset' ); ?><button class="button"><?php esc_html_e( 'Reset all settings', 'wbw-variation-swatches' ); ?></button></form>
					</section>
					<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>
				<aside class="wbwsw-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-variation-swatches' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-variation-swatches' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Changes at once. Save to use it in your store.', 'wbw-variation-swatches' ); ?></p>
					<?php self::preview(); ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function preview() {
		$item = static function ( $name, $kind, $color = '', $color2 = '' ) {
			return array( 'value' => $name, 'name' => $name, 'kind' => $kind, 'color' => $color, 'color2' => $color2, 'image' => 0, 'tip' => 0 );
		};
		$sets = array(
			array( __( 'Colour', 'wbw-variation-swatches' ), array( $item( __( 'Navy', 'wbw-variation-swatches' ), 'color', '#14274e' ), $item( __( 'Coral', 'wbw-variation-swatches' ), 'color', '#fb7d62' ), $item( __( 'Black and gold', 'wbw-variation-swatches' ), 'color', '#111111', '#d4a937' ), $item( __( 'Mint', 'wbw-variation-swatches' ), 'color', '#a9e5c8' ), $item( __( 'White', 'wbw-variation-swatches' ), 'color', '#ffffff' ) ) ),
			array( __( 'Size', 'wbw-variation-swatches' ), array( $item( 'S', 'label' ), $item( 'M', 'label' ), $item( 'L', 'label' ), $item( 'XL', 'label' ), $item( '2XL', 'label' ) ) ),
			array( __( 'Material', 'wbw-variation-swatches' ), array( $item( __( 'Cotton', 'wbw-variation-swatches' ), 'button' ), $item( __( 'Linen', 'wbw-variation-swatches' ), 'button' ) ) ),
		);
		echo '<div class="wbwsw wbwsw-demo ' . esc_attr( WBWSW_Options::classes() ) . '">';
		foreach ( $sets as $s ) {
			echo '<p class="wbwsw-demo-l"><strong>' . esc_html( $s[0] ) . '</strong></p>' . WBWSW_Front::group( array( 'label' => $s[0], 'items' => $s[1] ), $s[1][1]['value'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in group().
		}
		echo '</div><p class="description">' . esc_html__( 'The last colour is shown as out of stock, and the last size as a combination that does not exist.', 'wbw-variation-swatches' ) . '</p>';
		echo '<div class="wbwsw-tip wbwsw-tip-demo is-in">' . esc_html__( 'Tooltip', 'wbw-variation-swatches' ) . '</div>';
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Look at a product', 'wbw-variation-swatches' ), __( 'Dropdowns of variable products are swatches already. Colours with a common name are filled in.', 'wbw-variation-swatches' ) ),
			array( __( 'Set your colours and pictures', 'wbw-variation-swatches' ), __( 'Products → Attributes → Configure terms. Edit a term to choose a colour, a second colour or a picture.', 'wbw-variation-swatches' ) ),
			array( __( 'Choose the swatch type', 'wbw-variation-swatches' ), __( 'Products → Attributes → Edit: colour, image, label, button or a normal dropdown.', 'wbw-variation-swatches' ) ),
			array( __( 'Make exceptions', 'wbw-variation-swatches' ), __( 'A product has its own Swatches tab. A product category can show or hide swatches for all its products.', 'wbw-variation-swatches' ) ),
			array( __( 'Add a variation gallery', 'wbw-variation-swatches' ), __( 'Open a variation in the product and click Add pictures. The gallery changes when a shopper chooses it.', 'wbw-variation-swatches' ) ),
			array( __( 'Renew your key', 'wbw-variation-swatches' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key your store shows the normal dropdowns; colours and settings are kept.', 'wbw-variation-swatches' ) ),
		);
		echo '<ol class="wbwsw-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-variation-swatches' ) . '</h2><p>' . esc_html__( 'For your own product cards, for example in an Elementor loop template. Without id it uses the product of the card.', 'wbw-variation-swatches' ) . '</p><pre>[wbw_variation_swatches]</pre><pre>[wbw_variation_swatches id="12"]</pre>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-variation-swatches-plugin/">' . esc_html__( 'Full tutorial', 'wbw-variation-swatches' ) . '</a></p>';
	}
}
